<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\CashDrawerInterface;
use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Services\HardwareSimulator;

final readonly class VirtualCashDrawerDriver implements CashDrawerInterface
{
    public function __construct(private HardwareSimulator $simulator) {}

    public function open(): HardwareResult
    {
        $state = $this->simulator->state();
        // Tiroir piloté par l'imprimante (RJ11) : il ne s'ouvre pas si l'imprimante est hors ligne.
        if (! $state['printer_online']) {
            return HardwareResult::failed('printer_offline', 'Tiroir inaccessible : imprimante hors ligne.');
        }
        if (! $state['network']) {
            return HardwareResult::uncertain('Terminal déconnecté : l\'ouverture n\'a pas pu être confirmée.');
        }
        $this->simulator->update(['drawer_open' => true]);

        return HardwareResult::ok('Tiroir ouvert.');
    }

    public function isOpen(): ?bool
    {
        $state = $this->simulator->state();

        return $state['drawer_sensor'] ? (bool) $state['drawer_open'] : null;
    }
}
