<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;

/**
 * Comptage d'espèces : montant saisi directement ou par billetage (R-SES-02, R-SES-11).
 */
final readonly class CashCount
{
    public const int MAX_QUANTITY = 100_000;

    /**
     * @param  array<string, int>|null  $denominations  quantités non nulles par coupure
     */
    private function __construct(
        public Money $total,
        public ?array $denominations,
    ) {}

    /**
     * @param  array<string, mixed>|null  $denominations
     */
    public static function from(Currency $currency, ?int $amount, ?array $denominations, string $field): self
    {
        $allowed = $currency->denominations();
        $quantities = [];

        foreach ($denominations ?? [] as $key => $quantity) {
            if (! array_key_exists((string) $key, $allowed)) {
                throw BusinessRuleViolation::of('R-SES-11', $field, 'Coupure inconnue pour la devise '.$currency->value.'.');
            }
            if (! is_int($quantity) && ! (is_string($quantity) && ctype_digit($quantity))) {
                throw BusinessRuleViolation::of('R-SES-11', $field, 'Les quantités du billetage doivent être des nombres entiers.');
            }
            $quantity = (int) $quantity;
            if ($quantity < 0 || $quantity > self::MAX_QUANTITY) {
                throw BusinessRuleViolation::of('R-SES-11', $field, 'Chaque quantité doit être comprise entre 0 et 100 000.');
            }
            if ($quantity > 0) {
                $quantities[(string) $key] = $quantity;
            }
        }

        if ($quantities === []) {
            if ($amount === null) {
                throw BusinessRuleViolation::of('R-SES-02', $field, 'Saisissez le montant compté ou le billetage.');
            }

            return new self(self::bounded($amount, $currency, $field), null);
        }

        $sum = 0;
        foreach ($quantities as $key => $quantity) {
            $sum += $allowed[$key] * $quantity;
        }

        if ($amount !== null && $amount !== $sum) {
            throw BusinessRuleViolation::of(
                'R-SES-02',
                $field,
                'Le montant saisi ('.Money::of($amount, $currency)->format().') ne correspond pas au billetage ('.Money::of($sum, $currency)->format().').',
            );
        }

        // Ordre stable : celui des coupures de la devise.
        $ordered = [];
        foreach (array_keys($allowed) as $key) {
            if (isset($quantities[$key])) {
                $ordered[$key] = $quantities[$key];
            }
        }

        return new self(self::bounded($sum, $currency, $field), $ordered);
    }

    private static function bounded(int $amount, Currency $currency, string $field): Money
    {
        if ($amount < 0 || $amount > Money::MAX_AMOUNT) {
            throw BusinessRuleViolation::of('R-GEN-03', $field, 'Le montant doit être positif et raisonnable.');
        }

        return Money::of($amount, $currency);
    }
}
