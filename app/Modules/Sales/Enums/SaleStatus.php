<?php

declare(strict_types=1);

namespace App\Modules\Sales\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Finalized => 'Finalisée',
            self::Cancelled => 'Annulée',
        };
    }

    public function canFinalize(): bool
    {
        return $this === self::Draft;
    }

    public function isImmutable(): bool
    {
        return $this === self::Finalized;
    }
}
