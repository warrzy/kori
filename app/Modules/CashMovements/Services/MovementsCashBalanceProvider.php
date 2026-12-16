<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Contracts\CashBalanceProvider;
use App\Modules\Core\Support\Money;

/**
 * Contribution des mouvements espèces au solde théorique (R-SES-04, R-MOV-03).
 * Mobile Money et banque sont exclus : trésoreries distinctes.
 */
final class MovementsCashBalanceProvider implements CashBalanceProvider
{
    public function key(): string
    {
        return 'movements';
    }

    public function label(): string
    {
        return 'Mouvements espèces';
    }

    public function netFlow(CashSession $session): Money
    {
        // R-MOV-05 : un mouvement contre-passé (status=reversed) et son écriture
        // inverse (reverses_id) sont exclus — le solde revient à l'état antérieur.
        $rows = CashMovement::query()
            ->where('cash_session_id', $session->id)
            ->where('payment_method', PaymentMethod::Cash)
            ->where('status', MovementStatus::Posted)
            ->whereNull('reverses_id')
            ->get(['type', 'amount']);

        $net = 0;
        foreach ($rows as $row) {
            $net += $row->type === MovementType::Inflow ? $row->amount : -$row->amount;
        }

        return Money::of($net, $session->currency);
    }
}
