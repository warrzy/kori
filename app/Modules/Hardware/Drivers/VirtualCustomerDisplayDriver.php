<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\CustomerDisplayInterface;
use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Services\HardwareSimulator;

final readonly class VirtualCustomerDisplayDriver implements CustomerDisplayInterface
{
    public function __construct(private HardwareSimulator $simulator) {}

    public function show(array $lines): HardwareResult
    {
        $this->simulator->update(['display' => array_slice(array_map(fn (string $l) => mb_substr($l, 0, 40), $lines), 0, 8)]);

        return HardwareResult::ok();
    }

    public function clear(): HardwareResult
    {
        $this->simulator->update(['display' => []]);

        return HardwareResult::ok();
    }
}
