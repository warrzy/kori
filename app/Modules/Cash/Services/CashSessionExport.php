<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;

/**
 * Lignes du journal de caisse exporté (R-EXP-01). Montants en unités de la devise, sans séparateur de milliers.
 */
final class CashSessionExport
{
    public const array HEADERS = [
        'Référence', 'Caisse', 'Compte SYSCOHADA', 'Statut', 'Devise',
        'Ouverture', 'Ouvert par', 'Fonds d\'ouverture', 'Écart d\'ouverture',
        'Clôture', 'Clôturé par', 'Solde théorique', 'Montant compté', 'Écart de clôture', 'Justification',
        'Validation', 'Validé par',
    ];

    /**
     * @return list<string>
     */
    public static function row(CashSession $s, string $timezone): array
    {
        $amount = fn (?int $v): string => $v === null ? '' : number_format($v / (10 ** $s->currency->decimals()), $s->currency->decimals(), ',', '');
        $date = fn ($d): string => $d === null ? '' : $d->timezone($timezone)->format('d/m/Y H:i');

        return [
            $s->reference(),
            $s->register->name,
            $s->register->account_code,
            $s->status->label(),
            $s->currency->value,
            $date($s->opened_at),
            $s->opener->name,
            $amount($s->opening_amount),
            $amount($s->opening_difference),
            $date($s->closed_at),
            $s->closer !== null ? $s->closer->name : '',
            $amount($s->closing_expected_amount),
            $amount($s->closing_counted_amount),
            $amount($s->closing_difference),
            self::neutralize((string) $s->closing_note),
            $date($s->validated_at),
            $s->validator !== null ? $s->validator->name : '',
        ];
    }

    /** Neutralise l'injection de formules dans les tableurs (=, +, -, @). */
    private static function neutralize(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
