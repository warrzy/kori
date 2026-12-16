<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Cash\Services\ClosureSummary;
use App\Modules\Core\Support\Money;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Tenancy\Models\Company;

/**
 * Rapport X (intermédiaire, session ouverte) et rapport Z (clôture) d'une session de caisse.
 * Enrichi LOT 03 : entrées/sorties, rapprochement moyens, report du fonds (R-CLO-01…05, R-POS-08).
 */
final readonly class SessionReport
{
    public function __construct(
        private CashBalanceCalculator $calculator,
        private ClosureSummary $summary,
    ) {}

    public function ticket(CashSession $s, Company $company, string $type): Ticket
    {
        $s->loadMissing(['register', 'opener', 'closer', 'validator']);
        $tz = $company->timezone;
        $m = fn (?int $amount): string => Money::of((int) $amount, $s->currency)->format();
        $isZ = $type === 'z';
        $closure = $this->summary->for($s);

        $header = array_values(array_filter([$company->name, $company->address, $company->rccm !== null ? 'RCCM '.$company->rccm : null, $company->tax_id !== null ? 'NIF '.$company->tax_id : null]));

        $lines = [
            ['Caisse', $s->register->code],
            ['Compte SYSCOHADA', $s->register->account_code],
            ['Session', $s->reference()],
            ['Ouverture', $s->opened_at->timezone($tz)->format('d/m/Y H:i')],
            ['Ouvert par', $s->opener->name],
            ['Solde initial', $m($s->opening_amount)],
            ['Entrées espèces', $closure['cash_inflows']->format()],
            ['Sorties espèces', $closure['cash_outflows']->format()],
        ];

        foreach ($closure['payment_methods'] as $row) {
            $lines[] = [
                'Rapp. '.$row['label'],
                'E '.$row['inflows']->format().' / S '.$row['outflows']->format(),
            ];
        }

        $totals = [];
        if ($isZ && $s->closed_at !== null) {
            $lines[] = ['Clôture', $s->closed_at->timezone($tz)->format('d/m/Y H:i')];
            $lines[] = ['Clôturé par', $s->closer->name ?? '—'];
            $totals = [
                ['Solde théorique', $m($s->closing_expected_amount)],
                ['Montant compté', $m($s->closing_counted_amount)],
                ['Écart', $m($s->closing_difference)],
                ['Report du fonds', $m($s->closing_counted_amount)],
            ];
            if ($s->validated_at !== null) {
                $totals[] = ['Validé par', $s->validator->name ?? '—'];
            }
        } else {
            $totals = [
                ['Solde théorique', $this->calculator->expected($s)->format()],
                ['Report prévisionnel', $closure['float_carry']?->format() ?? '—'],
            ];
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
