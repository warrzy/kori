<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\BarcodeScannerInterface;
use App\Modules\Hardware\Services\BarcodeValidator;

final class VirtualScannerDriver implements BarcodeScannerInterface
{
    /**
     * @return list<string>
     */
    public function symbologies(): array
    {
        return ['EAN-8', 'EAN-13', 'UPC-A', 'CODE128', 'QR'];
    }

    public function decode(string $raw): ?string
    {
        return BarcodeValidator::normalize($raw);
    }
}
