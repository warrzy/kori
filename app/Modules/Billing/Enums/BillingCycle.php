<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return $this === self::Monthly ? 'Mensuel' : 'Annuel';
    }

    public function months(): int
    {
        return $this === self::Monthly ? 1 : 12;
    }
}
