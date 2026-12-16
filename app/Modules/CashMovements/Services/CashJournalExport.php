<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Support\Money;

/**
 * Export CSV du brouillard / journal (séparateur « ; », UTF-8 BOM).
 */
final class CashJournalExport
{
    public const array HEADERS = [
        'Numéro',
        'Date',
        'Type',
        'Moyen',
        'Caisse',
        'Session',
        'Libellé',
        'Catégorie',
        'Tiers',
        'Montant',
        'Devise',
        'Statut',
        'Saisi par',
    ];

    /**
     * @return list<string|int>
     */
    public static function row(CashMovement $movement, string $timezone): array
    {
        return [
            $movement->number,
            $movement->recorded_at->timezone($timezone)->format('d/m/Y H:i'),
            $movement->type->label(),
            $movement->payment_method->label(),
            $movement->register->code,
            $movement->session?->reference() ?? '',
            $movement->label,
            $movement->category !== null ? $movement->category->name : '',
            $movement->party !== null ? $movement->party->name : '',
            // Montant absolu : le type (entrée/sortie) porte le sens ; évite un « - » CSV
            // interprété comme formule tableur.
            Money::of(abs($movement->signedAmount()), $movement->currency)->format(),
            $movement->currency->value,
            $movement->status->label(),
            $movement->recorder->name,
        ];
    }
}
