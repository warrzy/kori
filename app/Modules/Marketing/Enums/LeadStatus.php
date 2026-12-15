<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Handled = 'handled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouveau',
            self::Handled => 'Traité',
        };
    }
}
