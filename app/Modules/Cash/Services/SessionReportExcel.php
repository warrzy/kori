<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Tenancy\Models\Company;

/**
 * Export Excel (SpreadsheetML) des rapports X / Z (R-CLO-03).
 * Ouvrable dans Excel / LibreOffice sans dépendance Composer.
 */
final class SessionReportExcel
{
    public function __construct(private ClosureSummary $summary) {}

    public function render(CashSession $session, Company $company): string
    {
        $session->loadMissing(['register', 'opener', 'closer', 'validator']);
        $data = $this->summary->for($session);
        $tz = $company->timezone;
        $type = $session->isOpen() ? 'X' : 'Z';

        $rows = [
            ['Rapport', 'Rapport '.$type.' — KORI CAISSE'],
            ['Entreprise', $company->name],
            ['Caisse', $session->register->code.' — '.$session->register->name],
            ['Session', $session->reference()],
            ['Statut', $session->status->label()],
            ['Devise', $session->currency->value],
            ['Ouverture', $session->opened_at->timezone($tz)->format('d/m/Y H:i')],
            ['Ouvert par', $session->opener->name],
            ['Solde initial', (string) $data['opening']->amount],
            ['Entrées espèces', (string) $data['cash_inflows']->amount],
            ['Sorties espèces', (string) $data['cash_outflows']->amount],
            ['Solde théorique', (string) $data['expected']->amount],
        ];

        if ($data['counted'] !== null) {
            $rows[] = ['Montant compté (physique)', (string) $data['counted']->amount];
        }
        if ($data['difference'] !== null) {
            $rows[] = ['Écart (+/-)', (string) $data['difference']->amount];
        }
        if ($session->closing_note !== null) {
            $rows[] = ['Justification écart', $session->closing_note];
        }
        if ($data['float_carry'] !== null) {
            $rows[] = ['Report du fonds', (string) $data['float_carry']->amount];
        }
        if ($session->closed_at !== null) {
            $rows[] = ['Clôture', $session->closed_at->timezone($tz)->format('d/m/Y H:i')];
            $rows[] = ['Clôturé par', $session->closer->name ?? '—'];
        }
        if ($session->validated_at !== null) {
            $rows[] = ['Validation', $session->validated_at->timezone($tz)->format('d/m/Y H:i')];
            $rows[] = ['Validé par', $session->validator->name ?? '—'];
        }

        $rows[] = ['', ''];
        $rows[] = ['Rapprochement par moyen', 'Entrées', 'Sorties', 'Net'];
        foreach ($data['payment_methods'] as $line) {
            $rows[] = [
                $line['label'],
                (string) $line['inflows']->amount,
                (string) $line['outflows']->amount,
                (string) $line['net']->amount,
            ];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            .' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'."\n";
        $xml .= '<Worksheet ss:Name="Rapport '.$type.'"><Table>'."\n";

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $cell) {
                $xml .= '<Cell><Data ss:Type="String">'.self::escape((string) $cell).'</Data></Cell>';
            }
            $xml .= '</Row>'."\n";
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return $xml;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
