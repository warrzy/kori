<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\PrinterInterface;
use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;

/**
 * Imprimante ESC/POS réseau (port RAW 9100). À utiliser depuis l'agent local ou un serveur situé
 * sur le même réseau que l'imprimante. NON VALIDÉ sur matériel physique (docs/POS_HARDWARE_TESTS.md).
 */
final readonly class EscPosNetworkPrinterDriver implements PrinterInterface
{
    public function __construct(
        private TicketRenderer $renderer,
        private string $host,
        private int $port = 9100,
        private float $timeout = 3.0,
    ) {}

    public function print(Ticket $ticket, PaperWidth $width): HardwareResult
    {
        $socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        if ($socket === false) {
            return HardwareResult::failed('printer_unreachable', 'Imprimante injoignable ('.$errstr.').');
        }
        stream_set_timeout($socket, (int) ceil($this->timeout));
        $bytes = $this->renderer->escpos($ticket, $width);
        $written = fwrite($socket, $bytes);
        fclose($socket);

        // Sans retour d'état (ESC/POS sans ASB), l'impression effective n'est pas garantie.
        return $written === strlen($bytes)
            ? HardwareResult::uncertain('Données envoyées ; confirmation matérielle non disponible.')
            : HardwareResult::failed('write_failed', 'Envoi incomplet vers l\'imprimante.');
    }

    public function status(): HardwareResult
    {
        $socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        if ($socket === false) {
            return HardwareResult::failed('printer_unreachable', 'Imprimante injoignable.');
        }
        fclose($socket);

        return HardwareResult::ok('Joignable sur le réseau.');
    }
}
