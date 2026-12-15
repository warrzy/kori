<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Drivers;

use App\Modules\Hardware\Contracts\PrinterInterface;
use App\Modules\Hardware\Data\HardwareResult;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Hardware\Services\HardwareSimulator;

/**
 * Imprimante thermique virtuelle : conserve l'aperçu exact du ticket (58/80 mm) et génère le flux ESC/POS.
 */
final readonly class VirtualPrinterDriver implements PrinterInterface
{
    public function __construct(private HardwareSimulator $simulator, private TicketRenderer $renderer) {}

    public function print(Ticket $ticket, PaperWidth $width): HardwareResult
    {
        $state = $this->simulator->state();
        if (! $state['printer_online']) {
            return HardwareResult::failed('printer_offline', 'Imprimante hors ligne.');
        }
        if (! $state['paper']) {
            return HardwareResult::failed('paper_out', 'Plus de papier dans l\'imprimante.');
        }

        // Le flux ESC/POS est réellement généré : sa construction fait partie du test.
        $this->renderer->escpos($ticket, $width);
        $this->simulator->recordTicket($ticket->title, $width->value, $this->renderer->preview($ticket, $width), $ticket->duplicate);

        return HardwareResult::ok('Ticket imprimé sur l\'imprimante virtuelle.');
    }

    public function status(): HardwareResult
    {
        $state = $this->simulator->state();

        return match (true) {
            ! $state['printer_online'] => HardwareResult::failed('printer_offline', 'Imprimante hors ligne.'),
            ! $state['paper'] => HardwareResult::failed('paper_out', 'Plus de papier.'),
            default => HardwareResult::ok('Prête.'),
        };
    }
}
