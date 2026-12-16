<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Actions;

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Events\CashMovementReversed;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Services\MovementNumberGenerator;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Annulation par contre-passation (R-MOV-05) — jamais de suppression.
 */
final readonly class ReverseCashMovement
{
    public function __construct(
        private AuditLogger $audit,
        private MovementNumberGenerator $numbers,
    ) {}

    public function handle(CashMovement $movement, User $user, ?string $note = null): CashMovement
    {
        $reversal = DB::transaction(function () use ($movement, $user, $note): CashMovement {
            /** @var CashMovement $original */
            $original = CashMovement::query()->whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if (! $original->isPosted()) {
                throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Ce mouvement a déjà été contre-passé.');
            }
            if ($original->reverses_id !== null) {
                throw BusinessRuleViolation::of('R-MOV-05', 'movement', 'Une écriture de contre-passation ne peut pas être contre-passée.');
            }

            /** @var CashRegister $register */
            $register = CashRegister::query()->whereKey($original->cash_register_id)->lockForUpdate()->firstOrFail();

            $opposite = $original->type === MovementType::Inflow ? MovementType::Outflow : MovementType::Inflow;

            if ($original->payment_method->affectsCashSessionBalance()) {
                $session = $register->openSession()->lockForUpdate()->first();
                if ($session === null || $session->id !== $original->cash_session_id) {
                    throw BusinessRuleViolation::of(
                        'R-MOV-05',
                        'movement',
                        'La contre-passation d\'un mouvement espèces exige que la même session soit encore ouverte.',
                    );
                }
                if ($session->status !== CashSessionStatus::Open) {
                    throw BusinessRuleViolation::of('R-MOV-06', 'session', 'La session n\'est plus ouverte.');
                }
            }

            $ids = $this->numbers->next($register, $opposite);
            $reversal = new CashMovement([
                'cash_register_id' => $register->id,
                'cash_session_id' => $original->cash_session_id,
                'sequence' => $ids['sequence'],
                'number' => $ids['number'],
                'type' => $opposite,
                'payment_method' => $original->payment_method,
                'currency' => $original->currency,
                'amount' => $original->amount,
                'label' => 'Contre-passation '.$original->number,
                'note' => RecordCashMovement::normalizeNote($note) ?? 'Contre-passation de '.$original->number,
                'status' => MovementStatus::Posted,
                'category_id' => $original->category_id,
                'party_id' => $original->party_id,
                'reverses_id' => $original->id,
                'recorded_by' => $user->id,
                'recorded_at' => now(),
            ]);
            $reversal->save();

            $original->forceFill([
                'status' => MovementStatus::Reversed,
                'reversed_by_id' => $reversal->id,
            ])->save();

            $this->audit->log('cash_movement.reversed', $original, [
                'number' => $original->number,
                'reversal' => $reversal->number,
                'amount' => $original->amount,
            ]);

            return $reversal;
        });

        CashMovementReversed::dispatch($reversal, $movement);

        return $reversal;
    }
}
