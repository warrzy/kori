<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Actions;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Hardware\Contracts\HardwareManagerInterface;
use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Models\CashDrawerOpening;
use App\Modules\Hardware\Models\PosTerminal;

/**
 * Ouverture du tiroir-caisse (R-POS-04, R-POS-05). Toute tentative est historisée, y compris les échecs.
 * Un résultat « incertain » n'est jamais rejoué automatiquement.
 */
final readonly class OpenCashDrawer
{
    public function __construct(private HardwareManagerInterface $hardware, private AuditLogger $audit) {}

    public function manual(CashRegister $register, User $user, string $justification, ?PosTerminal $terminal = null): HardwareResult
    {
        $justification = trim($justification);
        if (mb_strlen($justification) < 5) {
            throw BusinessRuleViolation::of('R-POS-04', 'justification', 'Justifiez l\'ouverture exceptionnelle du tiroir (5 caractères minimum).');
        }

        return $this->open($register, $user, 'manual', $justification, $terminal);
    }

    public function open(CashRegister $register, User $user, string $reason, ?string $justification = null, ?PosTerminal $terminal = null): HardwareResult
    {
        $result = $this->hardware->cashDrawer($terminal)->open();
        /** @var CashSession|null $session */
        $session = $register->openSession()->first();

        CashDrawerOpening::query()->create([
            'cash_register_id' => $register->id,
            'cash_session_id' => $session?->id,
            'pos_terminal_id' => $terminal?->id,
            'user_id' => $user->id,
            'reason' => $reason,
            'justification' => $justification,
            'result' => $result->status->value,
            'error_code' => $result->errorCode,
            'simulated' => true, // pilotes serveur du LOT 01.2 : simulateurs uniquement
        ]);
        $this->audit->log('pos.drawer_opened', $register, ['reason' => $reason, 'result' => $result->status->value]);

        return $result;
    }
}
