<?php

declare(strict_types=1);

namespace App\Modules\Core\Enums;

/**
 * Les 17 États parties au traité OHADA (R-ENT-03).
 */
enum OhadaCountry: string
{
    case BJ = 'BJ';
    case BF = 'BF';
    case CM = 'CM';
    case CF = 'CF';
    case KM = 'KM';
    case CG = 'CG';
    case CI = 'CI';
    case GA = 'GA';
    case GN = 'GN';
    case GW = 'GW';
    case GQ = 'GQ';
    case ML = 'ML';
    case NE = 'NE';
    case CD = 'CD';
    case SN = 'SN';
    case TD = 'TD';
    case TG = 'TG';

    public function label(): string
    {
        return match ($this) {
            self::BJ => 'Bénin',
            self::BF => 'Burkina Faso',
            self::CM => 'Cameroun',
            self::CF => 'Centrafrique',
            self::KM => 'Comores',
            self::CG => 'Congo',
            self::CI => "Côte d'Ivoire",
            self::GA => 'Gabon',
            self::GN => 'Guinée',
            self::GW => 'Guinée-Bissau',
            self::GQ => 'Guinée équatoriale',
            self::ML => 'Mali',
            self::NE => 'Niger',
            self::CD => 'République démocratique du Congo',
            self::SN => 'Sénégal',
            self::TD => 'Tchad',
            self::TG => 'Togo',
        };
    }

    public function defaultCurrency(): Currency
    {
        return match ($this) {
            self::BJ, self::BF, self::CI, self::GW, self::ML, self::NE, self::SN, self::TG => Currency::XOF,
            self::CM, self::CF, self::CG, self::GA, self::GQ, self::TD => Currency::XAF,
            self::GN => Currency::GNF,
            self::KM => Currency::KMF,
            self::CD => Currency::CDF,
        };
    }

    public function timezone(): string
    {
        return match ($this) {
            self::BJ, self::CM, self::CF, self::CG, self::GA, self::GQ, self::NE, self::TD => 'Africa/Lagos',
            self::KM => 'Indian/Comoro',
            self::CD => 'Africa/Kinshasa',
            default => 'Africa/Abidjan',
        };
    }

    /**
     * @return list<array{value: string, label: string, currency: string}>
     */
    public static function options(): array
    {
        $options = array_map(fn (self $c) => [
            'value' => $c->value,
            'label' => $c->label(),
            'currency' => $c->defaultCurrency()->value,
        ], self::cases());

        usort($options, fn (array $a, array $b) => strcmp(
            (string) iconv('UTF-8', 'ASCII//TRANSLIT', $a['label']),
            (string) iconv('UTF-8', 'ASCII//TRANSLIT', $b['label']),
        ));

        return $options;
    }
}
