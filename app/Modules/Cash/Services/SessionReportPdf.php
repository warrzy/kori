<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Hardware\Enums\PaperWidth;
use App\Modules\Hardware\Escpos\TicketRenderer;
use App\Modules\Hardware\Services\SessionReport;
use App\Modules\Tenancy\Models\Company;

/**
 * Export PDF des rapports X / Z (R-CLO-03, R-POS-08) — sans dépendance externe.
 */
final class SessionReportPdf
{
    public function __construct(
        private SessionReport $reports,
        private TicketRenderer $renderer,
    ) {}

    public function render(CashSession $session, Company $company, PaperWidth $width = PaperWidth::Mm80): string
    {
        $type = $session->isOpen() ? 'x' : 'z';
        // Courier Type1 ≈ 0,6 × taille : 48 cols à 10 pt dépassent 226 pt — adapter fonte/marges/cols.
        $pageWidth = $width === PaperWidth::Mm58 ? 164 : 226;
        $fontSize = 8;
        $margin = 8;
        $cols = self::pdfColumns($pageWidth, $fontSize, $margin);
        $lines = $this->renderer->preview($this->reports->ticket($session, $company, $type), $width, $cols);
        $lineHeight = $fontSize + 2;
        $contentHeight = max(160, count($lines) * $lineHeight + 40);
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

    /** Nombre de colonnes monospaces qui tiennent dans la page PDF (Courier ≈ 0,6 em). */
    private static function pdfColumns(float $pageWidth, float $fontSize, float $margin): int
    {
        $usable = $pageWidth - (2 * $margin);
        $charWidth = $fontSize * 0.6;

        return max(24, (int) floor($usable / $charWidth));
    }

    private static function pdfEscape(string $text): string
    {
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
