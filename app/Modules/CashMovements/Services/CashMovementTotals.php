<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Support\Money;

/**
 * Totaux espèces d'une session (encaissements / décaissements publiés).
 * Alimente le solde théorique via {@see MovementsCashBalanceProvider} (R-CLO-01, R-MOV-03).
 */
final class CashMovementTotals
{
    public function cashInflows(CashSession $session): Money
    {
        $amount = $this->sumByType($session, MovementType::Inflow);

        return Money::of($amount, $session->currency);
    }

    public function cashOutflows(CashSession $session): Money
    {
        $amount = $this->sumByType($session, MovementType::Outflow);

        return Money::of($amount, $session->currency);
    }

    public function netCashFlow(CashSession $session): Money
    {
        return $this->cashInflows($session)->minus($this->cashOutflows($session));
    }

    private function sumByType(CashSession $session, MovementType $type): int
    {
        return (int) CashMovement::query()
            ->where('cash_session_id', $session->id)
            ->where('payment_method', PaymentMethod::Cash)
            ->where('status', MovementStatus::Posted)
            ->whereNull('reverses_id')
            ->where('type', $type)
            ->sum('amount');
    }
}
