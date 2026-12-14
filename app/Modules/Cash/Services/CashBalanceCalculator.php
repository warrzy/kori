<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Contracts\CashBalanceProvider;
use App\Modules\Core\Support\Money;

/**
 * Solde théorique d'une session (R-SES-04) :
 * fonds d'ouverture + somme des flux fournis par les modules (LOT 02+).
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

    /**
     * Détail affiché à l'écran de clôture.
     *
     * @return list<array{key: string, label: string, amount: Money}>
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
}
