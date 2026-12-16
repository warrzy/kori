<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Support\Money;

/**
 * Synthèse de clôture : solde initial, entrées/sorties, théorique vs physique,
 * écart, report du fonds et rapprochement par moyen (R-CLO-01 … R-CLO-05).
 *
 * @phpstan-type BreakdownLine array{key: string, label: string, amount: Money}
 * @phpstan-type PaymentLine array{method: string, label: string, inflows: Money, outflows: Money, net: Money}
 */
final readonly class ClosureSummary
{
    public function __construct(private CashBalanceCalculator $calculator) {}

    /**
     * @return array{
     *     opening: Money,
     *     cash_inflows: Money,
     *     cash_outflows: Money,
     *     expected: Money,
     *     counted: Money|null,
     *     difference: Money|null,
     *     float_carry: Money|null,
     *     breakdown: list<BreakdownLine>,
     *     payment_methods: list<PaymentLine>
     * }
     */
    public function for(CashSession $session): array
    {
        $currency = $session->currency;
        $opening = Money::of($session->opening_amount, $currency);
        $expected = $this->calculator->expected($session);
        $inflows = $this->calculator->cashInflows($session);
        $outflows = $this->calculator->cashOutflows($session);

        $counted = $session->closing_counted_amount !== null
            ? Money::of($session->closing_counted_amount, $currency)
            : null;
        $difference = $session->closing_difference !== null
            ? Money::of($session->closing_difference, $currency)
            : ($counted !== null ? $counted->minus($expected) : null);

        // R-CLO-05 : le report du fonds est le montant compté à la clôture
        // (référence d'ouverture de la session suivante). Sur une session ouverte,
        // on affiche le théorique comme report prévisionnel.
        $floatCarry = $counted ?? ($session->isOpen() ? $expected : null);

        return [
            'opening' => $opening,
            'cash_inflows' => $inflows,
            'cash_outflows' => $outflows,
            'expected' => $expected,
            'counted' => $counted,
            'difference' => $difference,
            'float_carry' => $floatCarry,
            'breakdown' => $this->calculator->closureBreakdown($session),
            'payment_methods' => $this->calculator->paymentReconciliation($session),
        ];
    }
}
