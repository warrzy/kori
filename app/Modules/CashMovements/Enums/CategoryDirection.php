<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Enums;

enum CategoryDirection: string
{
    case Inflow = 'inflow';
    case Outflow = 'outflow';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Inflow => 'Encaissements',
            self::Outflow => 'Décaissements',
            self::Both => 'Les deux',
        };
    }

    public function allows(MovementType $type): bool
    {
        return $this === self::Both || $this->value === $type->value;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $d) => ['value' => $d->value, 'label' => $d->label()], self::cases());
    }
}
