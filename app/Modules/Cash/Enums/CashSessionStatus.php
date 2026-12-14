<?php

declare(strict_types=1);

namespace App\Modules\Cash\Enums;

/**
 * Cycle de vie d'une session (R-SES-09) : ouverte → clôturée → validée.
 */
enum CashSessionStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Validated = 'validated';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ouverte',
            self::Closed => 'Clôturée',
            self::Validated => 'Validée',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Open => $next === self::Closed,
            self::Closed => $next === self::Validated,
            self::Validated => false,
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
