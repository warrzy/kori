<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Contracts\CashBalanceProvider;
use App\Modules\Core\Contracts\DetailedCashFlowProvider;
use App\Modules\Core\Contracts\PaymentReconciliationProvider;
use App\Modules\Core\Support\Money;

/**
 * Solde théorique d'une session (R-SES-04) :
 * fonds d'ouverture + somme des flux fournis par les modules (LOT 02+).
 *
 * @phpstan-type BreakdownLine array{key: string, label: string, amount: Money}
 * @phpstan-type PaymentLine array{method: string, label: string, inflows: Money, outflows: Money, net: Money}
 */
final readonly class CashBalanceCalculator
{
    /**
     * @param  iterable<CashBalanceProvider>  $providers
     */
    public function __construct(private iterable $providers) {}

    public function expected(CashSession $session): Money
    {
        $total = Money::of($session->opening_amount, $session->currency);

        foreach ($this->providers as $provider) {
            $total = $total->plus($provider->netFlow($session));
        }

        return $total;
    }

    /** Somme des encaissements espèces détaillés (R-CLO-01). */
    public function cashInflows(CashSession $session): Money
    {
        $total = Money::of(0, $session->currency);

        foreach ($this->providers as $provider) {
            if ($provider instanceof DetailedCashFlowProvider) {
                $total = $total->plus($provider->cashInflows($session));
            }
        }

        return $total;
    }

    /** Somme des décaissements espèces détaillés (R-CLO-01). */
    public function cashOutflows(CashSession $session): Money
    {
        $total = Money::of(0, $session->currency);

        foreach ($this->providers as $provider) {
            if ($provider instanceof DetailedCashFlowProvider) {
                $total = $total->plus($provider->cashOutflows($session));
            }
        }

        return $total;
    }

    /**
     * Détail historique (compatibilité LOT 01) : ouverture + flux net par provider.
     *
     * @return list<BreakdownLine>
     */
    public function breakdown(CashSession $session): array
    {
        $lines = [[
            'key' => 'opening',
            'label' => 'Fonds d\'ouverture',
            'amount' => Money::of($session->opening_amount, $session->currency),
        ]];

        foreach ($this->providers as $provider) {
            $lines[] = ['key' => $provider->key(), 'label' => $provider->label(), 'amount' => $provider->netFlow($session)];
        }

        return $lines;
    }

    /**
     * Détail de clôture : ouverture, entrées, sorties, puis flux nets non détaillés (R-CLO-01).
     *
     * @return list<BreakdownLine>
     */
    public function closureBreakdown(CashSession $session): array
    {
        $lines = [[
            'key' => 'opening',
            'label' => 'Solde initial (fonds d\'ouverture)',
            'amount' => Money::of($session->opening_amount, $session->currency),
        ]];

        $hasDetailed = false;
        foreach ($this->providers as $provider) {
            if ($provider instanceof DetailedCashFlowProvider) {
                $hasDetailed = true;
                $inflows = $provider->cashInflows($session);
                $outflows = $provider->cashOutflows($session);
                if (! $inflows->isZero() || ! $outflows->isZero() || $provider->key() === 'movements') {
                    $lines[] = [
                        'key' => $provider->key().'_in',
                        'label' => 'Entrées espèces'.($provider->key() === 'movements' ? '' : ' ('.$provider->label().')'),
                        'amount' => $inflows,
                    ];
                    $lines[] = [
                        'key' => $provider->key().'_out',
                        'label' => 'Sorties espèces'.($provider->key() === 'movements' ? '' : ' ('.$provider->label().')'),
                        'amount' => Money::of(-$outflows->amount, $session->currency),
                    ];
                }
            } else {
                $lines[] = ['key' => $provider->key(), 'label' => $provider->label(), 'amount' => $provider->netFlow($session)];
            }
        }

        if (! $hasDetailed) {
            // Sans provider détaillé, conserver le breakdown classique après l'ouverture.
            return $this->breakdown($session);
        }

        return $lines;
    }

    /**
     * @return list<PaymentLine>
     */
    public function paymentReconciliation(CashSession $session): array
    {
        $lines = [];

        foreach ($this->providers as $provider) {
            if ($provider instanceof PaymentReconciliationProvider) {
                foreach ($provider->reconcileByPaymentMethod($session) as $line) {
                    $lines[] = $line;
                }
            }
        }

        return $lines;
    }
}
