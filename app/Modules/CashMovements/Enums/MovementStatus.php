<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Enums;

enum MovementStatus: string
{
    case Posted = 'posted';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Posted => 'Comptabilisé',
            self::Reversed => 'Contre-passé',
        };
    }
}
