<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Hardware\Enums\PaperWidth;

/**
 * Imprimante de tickets, quel que soit le fabricant ou le transport (ESC/POS, agent local, SDK Android…).
 */
interface PrinterInterface
{
    public function print(Ticket $ticket, PaperWidth $width): HardwareResult;

    /** État matériel si l'appareil sait le fournir (papier, capot, hors ligne). */
    public function status(): HardwareResult;
}
