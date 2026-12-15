<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

use App\Modules\Hardware\Models\PosTerminal;

/**
 * Résout le pilote de chaque périphérique d'un terminal à partir de sa configuration.
 * Le code métier ne dépend que des interfaces, jamais d'une marque ou d'un modèle.
 */
interface HardwareManagerInterface
{
    public function printer(?PosTerminal $terminal = null): PrinterInterface;

    public function cashDrawer(?PosTerminal $terminal = null): CashDrawerInterface;

    public function scanner(?PosTerminal $terminal = null): BarcodeScannerInterface;

    public function customerDisplay(?PosTerminal $terminal = null): CustomerDisplayInterface;

    public function scale(?PosTerminal $terminal = null): ScaleInterface;

    public function paymentTerminal(?PosTerminal $terminal = null): PaymentTerminalInterface;
}
