<?php

declare(strict_types=1);

namespace App\Modules\Core\Enums;

/**
 * Devises de l'espace OHADA (R-GEN-02, R-ENT-03).
 */
enum Currency: string
{
    case XOF = 'XOF';
    case XAF = 'XAF';
    case GNF = 'GNF';
    case KMF = 'KMF';
    case CDF = 'CDF';

    public function label(): string
    {
        return match ($this) {
            self::XOF => 'Franc CFA (BCEAO)',
            self::XAF => 'Franc CFA (BEAC)',
            self::GNF => 'Franc guinéen',
            self::KMF => 'Franc comorien',
            self::CDF => 'Franc congolais',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::XOF, self::XAF => 'FCFA',
            self::GNF => 'GNF',
            self::KMF => 'KMF',
            self::CDF => 'CDF',
        };
    }

    /** Nombre de décimales de l'unité mineure. */
    public function decimals(): int
    {
        return match ($this) {
            self::CDF => 2,
            default => 0,
        };
    }

    /**
     * Coupures utilisables pour le billetage, de la plus grande à la plus petite (R-SES-11).
     * Clé : identifiant stable (note_10000, coin_500), valeur : montant en unités mineures.
     *
     * @return array<string, int>
     */
    public function denominations(): array
    {
        return match ($this) {
            self::XOF => [
                'note_10000' => 10000, 'note_5000' => 5000, 'note_2000' => 2000, 'note_1000' => 1000, 'note_500' => 500,
                'coin_500' => 500, 'coin_250' => 250, 'coin_200' => 200, 'coin_100' => 100, 'coin_50' => 50,
                'coin_25' => 25, 'coin_10' => 10, 'coin_5' => 5, 'coin_1' => 1,
            ],
            self::XAF => [
                'note_10000' => 10000, 'note_5000' => 5000, 'note_2000' => 2000, 'note_1000' => 1000, 'note_500' => 500,
                'coin_500' => 500, 'coin_100' => 100, 'coin_50' => 50, 'coin_25' => 25, 'coin_10' => 10,
                'coin_5' => 5, 'coin_2' => 2, 'coin_1' => 1,
            ],
            self::GNF => [
                'note_20000' => 20000, 'note_10000' => 10000, 'note_5000' => 5000, 'note_2000' => 2000,
                'note_1000' => 1000, 'note_500' => 500,
            ],
            self::KMF => [
                'note_10000' => 10000, 'note_5000' => 5000, 'note_2000' => 2000, 'note_1000' => 1000, 'note_500' => 500,
                'coin_100' => 100, 'coin_50' => 50, 'coin_25' => 25, 'coin_10' => 10, 'coin_5' => 5,
            ],
            self::CDF => [
                'note_20000' => 2000000, 'note_10000' => 1000000, 'note_5000' => 500000, 'note_1000' => 100000,
                'note_500' => 50000, 'note_200' => 20000, 'note_100' => 10000, 'note_50' => 5000,
            ],
        };
    }

    /**
     * @return list<array{value: string, label: string, symbol: string, decimals: int}>
     */
    public static function options(): array
    {
        return array_map(fn (self $c) => [
            'value' => $c->value,
            'label' => $c->label(),
            'symbol' => $c->symbol(),
            'decimals' => $c->decimals(),
        ], self::cases());
    }
}
