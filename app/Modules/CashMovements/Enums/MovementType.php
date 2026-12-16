<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Enums;

enum MovementType: string
{
    case Inflow = 'inflow';
    case Outflow = 'outflow';

    public function label(): string
    {
        return match ($this) {
            self::Inflow => 'Encaissement',
            self::Outflow => 'Décaissement',
        };
    }

    public function voucherTitle(): string
    {
        return match ($this) {
            self::Inflow => 'Bon d\'entrée',
            self::Outflow => 'Bon de sortie',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $t) => ['value' => $t->value, 'label' => $t->label()], self::cases());
    }
}
