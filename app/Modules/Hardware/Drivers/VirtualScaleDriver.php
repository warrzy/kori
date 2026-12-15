<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\ScaleInterface;
use App\Modules\Hardware\Services\HardwareSimulator;

final readonly class VirtualScaleDriver implements ScaleInterface
{
    public function __construct(private HardwareSimulator $simulator) {}

    public function weightGrams(): ?int
    {
        $grams = $this->simulator->state()['scale_grams'];

        return is_int($grams) ? $grams : null;
    }

    public function tare(): bool
    {
        $this->simulator->update(['scale_grams' => 0]);

        return true;
    }
}
