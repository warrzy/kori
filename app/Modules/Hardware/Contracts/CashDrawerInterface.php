<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

use App\Modules\Hardware\Data\HardwareResult;

interface CashDrawerInterface
{
    public function open(): HardwareResult;

    /** true = ouvert, false = fermé, null = capteur absent. */
    public function isOpen(): ?bool;
}
