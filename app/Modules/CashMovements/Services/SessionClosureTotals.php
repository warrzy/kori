<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Core\Support\Money;

/**
 * Synthèse de clôture : fonds, flux espèces et solde théorique (R-CLO-01 à R-CLO-04).
 */
final readonly class SessionClosureTotals
{
    public function __construct(
        private CashBalanceCalculator $calculator,
        private CashMovementTotals $movements,
    ) {}

    /**
     * @return array{
     *     opening: Money,
     *     cash_inflows: Money,
     *     cash_outflows: Money,
     *     net_cash_flow: Money,
     *     theoretical: Money,
     * }
     */
    public function forSession(CashSession $session): array
    {
        return [
            'opening' => Money::of($session->opening_amount, $session->currency),
            'cash_inflows' => $this->movements->cashInflows($session),
            'cash_outflows' => $this->movements->cashOutflows($session),
            'net_cash_flow' => $this->movements->netCashFlow($session),
            'theoretical' => $this->calculator->expected($session),
        ];
    }
}
