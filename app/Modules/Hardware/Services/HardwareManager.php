<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

use App\Modules\Hardware\Contracts\BarcodeScannerInterface;
use App\Modules\Hardware\Contracts\CashDrawerInterface;
use App\Modules\Hardware\Contracts\CustomerDisplayInterface;
use App\Modules\Hardware\Contracts\HardwareManagerInterface;
use App\Modules\Hardware\Contracts\PaymentTerminalInterface;
use App\Modules\Hardware\Contracts\PrinterInterface;
use App\Modules\Hardware\Contracts\ScaleInterface;
use App\Modules\Hardware\Drivers\EscPosNetworkPrinterDriver;
use App\Modules\Hardware\Drivers\SimulatedPaymentTerminal;
use App\Modules\Hardware\Drivers\VirtualCashDrawerDriver;
use App\Modules\Hardware\Drivers\VirtualCustomerDisplayDriver;
use App\Modules\Hardware\Drivers\VirtualPrinterDriver;
use App\Modules\Hardware\Drivers\VirtualScaleDriver;
use App\Modules\Hardware\Drivers\VirtualScannerDriver;
use App\Modules\Hardware\Enums\PeripheralType;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Hardware\Models\PosPeripheral;
use App\Modules\Hardware\Models\PosTerminal;
use LogicException;

/**
 * Sélection du pilote selon la configuration du périphérique. Pilotes côté serveur :
 *  - virtual        : simulateurs (développement, recette, démonstration) ;
 *  - escpos_network : imprimante ESC/POS réseau joignable depuis ce serveur (non validé physiquement).
 * Les pilotes « agent », « android_native » et « browser » s'exécutent côté client (resources/js/hardware).
 */
final readonly class HardwareManager implements HardwareManagerInterface
{
    public function __construct(
        private HardwareSimulator $simulator,
        private TicketRenderer $renderer,
    ) {}

    public function printer(?PosTerminal $terminal = null): PrinterInterface
    {
        $p = $this->peripheral($terminal, PeripheralType::Printer);
        $driver = $p !== null ? $p->driver : 'virtual';

        return match ($driver) {
            'escpos_network' => new EscPosNetworkPrinterDriver(
                $this->renderer,
                (string) (($p !== null ? $p->config['host'] : null) ?? ''),
                (int) (($p !== null ? $p->config['port'] : null) ?? 9100),
            ),
            'virtual' => new VirtualPrinterDriver($this->simulator, $this->renderer),
            default => throw new LogicException('Pilote exécuté côté client : '.$driver),
        };
    }

    public function cashDrawer(?PosTerminal $terminal = null): CashDrawerInterface
    {
        return new VirtualCashDrawerDriver($this->simulator);
    }

    public function scanner(?PosTerminal $terminal = null): BarcodeScannerInterface
    {
        return new VirtualScannerDriver;
    }

    public function customerDisplay(?PosTerminal $terminal = null): CustomerDisplayInterface
    {
        return new VirtualCustomerDisplayDriver($this->simulator);
    }

    public function scale(?PosTerminal $terminal = null): ScaleInterface
    {
        return new VirtualScaleDriver($this->simulator);
    }

    public function paymentTerminal(?PosTerminal $terminal = null): PaymentTerminalInterface
    {
        // Aucun prestataire réel connecté au LOT 01.2 ; le simulateur refuse la production.
        return new SimulatedPaymentTerminal($this->simulator);
    }

    private function peripheral(?PosTerminal $terminal, PeripheralType $type): ?PosPeripheral
    {
        if ($terminal === null) {
            return null;
        }

        /** @var PosPeripheral|null */
        return $terminal->peripherals()->where('type', $type->value)->where('is_active', true)->first();
    }
}
