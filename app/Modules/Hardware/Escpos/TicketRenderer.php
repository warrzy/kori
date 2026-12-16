<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Escpos;

use App\Modules\Hardware\Data\Ticket;
use App\Modules\Hardware\Enums\PaperWidth;

/**
 * Rendu d'un ticket : aperçu texte (simulateur, écran) et flux ESC/POS (imprimante réelle via agent).
 * Les deux rendus partagent la même mise en page pour que l'aperçu soit fidèle.
 */
final class TicketRenderer
{
    /**
     * @return list<string>
     */
    public function preview(Ticket $ticket, PaperWidth $width, ?int $columns = null): array
    {
        $cols = $columns ?? $width->columns();
        $out = [];
        if ($ticket->duplicate) {
            $out[] = self::center('*** DUPLICATA ***', $cols);
        }
        foreach ($ticket->header as $line) {
            foreach (self::wrap($line, $cols) as $l) {
                $out[] = self::center($l, $cols);
            }
        }
        $out[] = str_repeat('=', $cols);
        $out[] = self::center(mb_strtoupper($ticket->title), $cols);
        $out[] = str_repeat('=', $cols);
        foreach ($ticket->lines as [$label, $value]) {
            array_push($out, ...self::pair($label, $value, $cols));
        }
        if ($ticket->totals !== []) {
            $out[] = str_repeat('-', $cols);
            foreach ($ticket->totals as [$label, $value]) {
                array_push($out, ...self::pair($label, $value, $cols));
            }
        }
        if ($ticket->footer !== []) {
            $out[] = str_repeat('-', $cols);
            foreach ($ticket->footer as $line) {
                foreach (self::wrap($line, $cols) as $l) {
                    $out[] = self::center($l, $cols);
                }
            }
        }
        if ($ticket->barcode !== null) {
            $out[] = self::center('[CODE-BARRES '.$ticket->barcode.']', $cols);
        }
        if ($ticket->qrCode !== null) {
            $out[] = self::center('[QR CODE]', $cols);
        }
        if ($ticket->duplicate) {
            $out[] = self::center('*** DUPLICATA ***', $cols);
        }

        return $out;
    }

    public function escpos(Ticket $ticket, PaperWidth $width, bool $openDrawer = false): string
    {
        $cols = $width->columns();
        $e = (new EscPosEncoder)->initialize();
        if ($ticket->duplicate) {
            $e->align('center')->bold()->line('*** DUPLICATA ***')->bold(false);
        }
        $e->align('center');
        foreach ($ticket->header as $i => $line) {
            $i === 0 ? $e->bold()->size(1, 2)->line($line)->size()->bold(false) : $e->line($line);
        }
        $e->align('left')->line(str_repeat('=', $cols))->align('center')->bold()->line(mb_strtoupper($ticket->title))->bold(false)
            ->align('left')->line(str_repeat('=', $cols));
        foreach ($ticket->lines as [$label, $value]) {
            foreach (self::pair($label, $value, $cols) as $l) {
                $e->line($l);
            }
        }
        if ($ticket->totals !== []) {
            $e->line(str_repeat('-', $cols))->bold();
            foreach ($ticket->totals as [$label, $value]) {
                foreach (self::pair($label, $value, $cols) as $l) {
                    $e->line($l);
                }
            }
            $e->bold(false);
        }
        $e->align('center');
        foreach ($ticket->footer as $line) {
            $e->line($line);
        }
        if ($ticket->barcode !== null) {
            $e->barcode128($ticket->barcode)->feed();
        }
        if ($ticket->qrCode !== null) {
            $e->qrCode($ticket->qrCode)->feed();
        }
        if ($ticket->duplicate) {
            $e->bold()->line('*** DUPLICATA ***')->bold(false);
        }
        $e->feed(3);
        if ($ticket->cut) {
            $e->cut();
        }
        // Jamais d'ouverture du tiroir sur un duplicata.
        if ($openDrawer && ! $ticket->duplicate) {
            $e->pulseDrawer();
        }

        return $e->bytes();
    }

    /**
     * @return list<string>
     */
    private static function pair(string $label, string $value, int $cols): array
    {
        $value = str_replace(["\u{202F}", "\u{00A0}"], ' ', $value);
        $space = $cols - mb_strlen($value) - 1;
        if ($space >= 4 && mb_strlen($label) <= $space) {
            return [$label.str_repeat(' ', $cols - mb_strlen($label) - mb_strlen($value)).$value];
        }

        return [...self::wrap($label, $cols), str_pad('', max(0, $cols - mb_strlen($value))).$value];
    }

    /**
     * @return list<string>
     */
    private static function wrap(string $text, int $cols): array
    {
        $text = str_replace(["\u{202F}", "\u{00A0}"], ' ', $text);
        $lines = [];
        foreach (explode("\n", wordwrap($text, $cols, "\n", true)) as $l) {
            $lines[] = mb_substr($l, 0, $cols);
        }

        return $lines;
    }

    private static function center(string $text, int $cols): string
    {
        $len = mb_strlen($text);
        if ($len >= $cols) {
            return mb_substr($text, 0, $cols);
        }
        $left = intdiv($cols - $len, 2);

        return str_repeat(' ', $left).$text;
    }
}
