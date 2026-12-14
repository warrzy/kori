<?php

declare(strict_types=1);

namespace App\Modules\Core\Support;

use App\Modules\Core\Enums\Currency;
use InvalidArgumentException;
use JsonSerializable;

/**
 * Montant immuable en unités mineures (R-GEN-02). Jamais de flottant.
 */
final readonly class Money implements JsonSerializable
{
    public const int MAX_AMOUNT = 999_999_999_999;

    public function __construct(
        public int $amount,
        public Currency $currency,
    ) {}

    public static function of(int $amount, Currency $currency): self
    {
        return new self($amount, $currency);
    }

    public static function zero(Currency $currency): self
    {
        return new self(0, $currency);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    /**
     * Format français : « 1 250 000 FCFA », « -500 FCFA », « 12,50 CDF ».
     * Séparateur des milliers : espace insécable fine (U+202F), comme Intl fr-FR.
     */
    public function format(): string
    {
        $decimals = $this->currency->decimals();
        $absolute = abs($this->amount);
        $units = intdiv($absolute, 10 ** $decimals);
        $fraction = $absolute % (10 ** $decimals);

        $formatted = number_format($units, 0, ',', "\u{202F}");
        if ($decimals > 0) {
            $formatted .= ','.str_pad((string) $fraction, $decimals, '0', STR_PAD_LEFT);
        }

        return ($this->amount < 0 ? '-' : '').$formatted."\u{00A0}".$this->currency->symbol();
    }

    /**
     * @return array{amount: int, currency: string, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'formatted' => $this->format(),
        ];
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Opération impossible entre deux devises différentes.');
        }
    }
}
