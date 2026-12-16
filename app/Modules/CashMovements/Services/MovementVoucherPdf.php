<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Services;

use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Hardware\Data\Ticket;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Tenancy\Models\Company;

/**
 * Bon d'entrée / sortie PDF thermique 58 mm ou 80 mm.
 * Générateur PDF minimal (texte) — sans dépendance externe.
 */
final class MovementVoucherPdf
{
    public function __construct(private TicketRenderer $renderer) {}

    public function ticket(CashMovement $movement, Company $company, bool $duplicate = false): Ticket
    {
        $movement->loadMissing(['register', 'party', 'category', 'recorder']);

        $ticket = new Ticket(
            title: $movement->type->voucherTitle(),
            header: [
                $company->name,
                $movement->register->code.' · '.$movement->register->name,
            ],
            lines: [
                ['N°', $movement->number],
                ['Date', $movement->recorded_at->timezone($company->timezone)->format('d/m/Y H:i')],
                ['Moyen', $movement->payment_method->label()],
                ['Libellé', $movement->label],
                ['Catégorie', $movement->category !== null ? $movement->category->name : '—'],
                ['Tiers', $movement->party !== null ? $movement->party->name : '—'],
                ['Par', $movement->recorder->name],
            ],
            totals: [
                ['Montant', $movement->money()->format()],
            ],
            footer: [
                'KORI CAISSE',
                $duplicate ? 'DUPLICATA' : 'Original',
            ],
            barcode: $movement->number,
        );

        return $duplicate ? $ticket->asDuplicate() : $ticket;
    }

    /**
     * @return list<string>
     */
    public function preview(CashMovement $movement, Company $company, PaperWidth $width, bool $duplicate = false): array
    {
        return $this->renderer->preview($this->ticket($movement, $company, $duplicate), $width);
    }

    public function render(CashMovement $movement, Company $company, PaperWidth $width, bool $duplicate = false): string
    {
        $lines = $this->preview($movement, $company, $width, $duplicate);
        $cols = $width->columns();
        $fontSize = $width === PaperWidth::Mm58 ? 9 : 10;
        $pageWidth = $width === PaperWidth::Mm58 ? 164 : 226; // points ≈ mm * 2.834
        $margin = 12;
        $lineHeight = $fontSize + 2;
        $contentHeight = max(120, count($lines) * $lineHeight + 40);
        $pageHeight = $contentHeight + 24;

        $content = "BT\n/F1 {$fontSize} Tf\n";
        $y = $pageHeight - $margin - $fontSize;
        foreach ($lines as $line) {
            $text = self::pdfEscape(mb_substr($line, 0, $cols));
            $content .= sprintf("1 0 0 1 %.2F %.2F Tm (%s) Tj\n", $margin, $y, $text);
            $y -= $lineHeight;
        }
        $content .= "ET\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            $pageWidth,
            $pageHeight,
        );
        $objects[] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."
0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer
<< /Size '.(count($objects) + 1).' /Root 1 0 R >>
startxref
'.$xref.'
%%EOF';

        return $pdf;
    }

    private static function pdfEscape(string $text): string
    {
        // Courier / PDF doc encoding approx. : translittération ASCII pour les accents courants.
        $map = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ç' => 'c', 'Ç' => 'C',
            '’' => "'", '‘' => "'", '“' => '"', '”' => '"',
            '–' => '-', '—' => '-', '€' => 'EUR',
            "\u{202F}" => ' ', "\u{00A0}" => ' ',
        ];
        $ascii = strtr($text, $map);
        $ascii = preg_replace('/[^\x20-\x7E]/', '?', $ascii) ?? $ascii;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
