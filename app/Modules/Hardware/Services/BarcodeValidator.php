<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

/**
 * Validation des codes lus (EAN-8, EAN-13, UPC-A avec clé de contrôle ; CODE128 imprimable).
 * Préparation des codes à poids/prix variable (préfixes GS1 20–29) : voir parseVariableMeasure().
 */
final class BarcodeValidator
{
    public static function normalize(string $raw): ?string
    {
        $code = trim($raw);
        if ($code === '' || mb_strlen($code) > 128) {
            return null;
        }
        if (ctype_digit($code) && in_array(strlen($code), [8, 12, 13], true)) {
            return self::checksumValid($code) ? $code : null;
        }

        return preg_match('/^[\x20-\x7E]+$/', $code) === 1 ? $code : null;
    }

    public static function checksumValid(string $digits): bool
    {
        $body = substr($digits, 0, -1);
        $sum = 0;
        $len = strlen($body);
        for ($i = 0; $i < $len; $i++) {
            $digit = (int) $body[$len - 1 - $i];
            $sum += $i % 2 === 0 ? $digit * 3 : $digit;
        }

        return (10 - $sum % 10) % 10 === (int) substr($digits, -1);
    }

    /**
     * EAN-13 à mesure variable (préfixe 2x) : article sur 5 chiffres, valeur sur 5 chiffres.
     * L'interprétation (poids en g ou prix) dépend du paramétrage du pays : LOT 06.
     *
     * @return array{item: string, value: int}|null
     */
    public static function parseVariableMeasure(string $ean13): ?array
    {
        if (strlen($ean13) !== 13 || $ean13[0] !== '2' || ! self::checksumValid($ean13)) {
            return null;
        }

        return ['item' => substr($ean13, 2, 5), 'value' => (int) substr($ean13, 7, 5)];
    }
}
