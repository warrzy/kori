<?php

declare(strict_types=1);

namespace App\Modules\Sales\Enums;

enum SalePaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::MobileMoney => 'Mobile Money',
            self::Other => 'Autre',
        };
    }

    public function postsToCashSession(): bool
    {
        return $this === self::Cash;
    }
}
