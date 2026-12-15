<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Enums;

enum PaperWidth: int
{
    case Mm58 = 58;
    case Mm80 = 80;

    /** Caractères par ligne en police A (12×24). */
    public function columns(): int
    {
        return $this === self::Mm58 ? 32 : 48;
    }
}
