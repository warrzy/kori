<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Contracts\CashBalanceProvider;
use App\Modules\Core\Support\Money;

/**
 * Contribution des mouvements espèces au solde théorique (R-SES-04, R-MOV-03).
 * Mobile Money et banque sont exclus : trésoreries distinctes.
 */
final class MovementsCashBalanceProvider implements CashBalanceProvider
{
    public function __construct(private CashMovementTotals $totals) {}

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
        // R-MOV-05 : lignes contre-passées exclues dans CashMovementTotals.
        return $this->totals->netCashFlow($session);
    }
}
