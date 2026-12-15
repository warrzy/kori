<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Core\Support\Money;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Tenancy\Models\Company;

/**
 * Rapport X (intermédiaire, session ouverte) et rapport Z (clôture) d'une session de caisse.
 * Les ventes et moyens de paiement s'y ajouteront aux LOT 02 et 04 via CashBalanceProvider.
 */
final readonly class SessionReport
{
    public function __construct(private CashBalanceCalculator $calculator) {}

    public function ticket(CashSession $s, Company $company, string $type): Ticket
    {
        $s->loadMissing(['register', 'opener', 'closer', 'validator']);
        $tz = $company->timezone;
        $m = fn (?int $amount): string => Money::of((int) $amount, $s->currency)->format();
        $isZ = $type === 'z';

        $header = array_values(array_filter([$company->name, $company->address, $company->rccm !== null ? 'RCCM '.$company->rccm : null, $company->tax_id !== null ? 'NIF '.$company->tax_id : null]));

        $lines = [
            ['Caisse', $s->register->code],
            ['Compte SYSCOHADA', $s->register->account_code],
            ['Session', $s->reference()],
            ['Ouverture', $s->opened_at->timezone($tz)->format('d/m/Y H:i')],
            ['Ouvert par', $s->opener->name],
            ['Fonds d\'ouverture', $m($s->opening_amount)],
        ];
        foreach ($this->calculator->breakdown($s) as $line) {
            if ($line['key'] !== 'opening') {
                $lines[] = [$line['label'], $line['amount']->format()];
            }
        }

        $totals = [];
        if ($isZ && $s->closed_at !== null) {
            $lines[] = ['Clôture', $s->closed_at->timezone($tz)->format('d/m/Y H:i')];
            $lines[] = ['Clôturé par', $s->closer->name ?? '—'];
            $totals = [
                ['Solde théorique', $m($s->closing_expected_amount)],
                ['Montant compté', $m($s->closing_counted_amount)],
                ['Écart', $m($s->closing_difference)],
            ];
            if ($s->validated_at !== null) {
                $totals[] = ['Validé par', $s->validator->name ?? '—'];
            }
        } else {
            $totals = [['Solde théorique', $this->calculator->expected($s)->format()]];
        }

        return new Ticket(
            title: $isZ ? 'Rapport Z - Clôture' : 'Rapport X - Intermédiaire',
            header: $header,
            lines: $lines,
            totals: $totals,
            footer: ['Édité le '.now($tz)->format('d/m/Y H:i'), $isZ ? 'Document de clôture' : 'Rapport intermédiaire - sans clôture'],
            barcode: $s->reference(),
        );
    }
}
