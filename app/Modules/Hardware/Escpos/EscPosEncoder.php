<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Escpos;

/**
 * Générateur de commandes ESC/POS standard (Epson et compatibles, dont la majorité des OEM).
 * Texte encodé en CP858 (Europe de l'Ouest + €) : é, è, à, ç, ô… et « FCFA » s'impriment correctement.
 */
final class EscPosEncoder
{
    private const string ESC = "\x1B";

    private const string GS = "\x1D";

    private string $buffer = '';

    public function initialize(): self
    {
        // ESC @ (réinitialisation) puis ESC t 19 (page de code 858).
        $this->buffer .= self::ESC.'@'.self::ESC."t\x13";

        return $this;
    }

    public function align(string $align): self
    {
        $this->buffer .= self::ESC.'a'.chr(['left' => 0, 'center' => 1, 'right' => 2][$align] ?? 0);

        return $this;
    }

    public function bold(bool $on = true): self
    {
        $this->buffer .= self::ESC.'E'.chr($on ? 1 : 0);

        return $this;
    }

    public function size(int $width = 1, int $height = 1): self
    {
        $this->buffer .= self::GS.'!'.chr((max(1, min(8, $width)) - 1) << 4 | (max(1, min(8, $height)) - 1));

        return $this;
    }

    public function text(string $text): self
    {
        $this->buffer .= self::toCp858($text);

        return $this;
    }

    public function line(string $text = ''): self
    {
        return $this->text($text)->feed(1);
    }

    public function feed(int $lines = 1): self
    {
        $this->buffer .= self::ESC.'d'.chr(max(0, min(255, $lines)));

        return $this;
    }

    /** Code-barres CODE128 (jeu B), hauteur 80 points, texte lisible dessous. */
    public function barcode128(string $data): self
    {
        $payload = '{B'.$data;
        $this->buffer .= self::GS.'h'.chr(80).self::GS.'w'.chr(2).self::GS.'H'.chr(2)
            .self::GS.'k'.chr(73).chr(strlen($payload)).$payload;

        return $this;
    }

    /** QR code (GS ( k), modèle 2, correction M. */
    public function qrCode(string $data, int $moduleSize = 6): self
    {
        $len = strlen($data) + 3;
        $pL = chr($len % 256);
        $pH = chr(intdiv($len, 256));
        $this->buffer .= self::GS."(k\x04\x00\x31\x41\x32\x00"            // modèle 2
            .self::GS."(k\x03\x00\x31\x43".chr(max(1, min(16, $moduleSize))) // taille
            .self::GS."(k\x03\x00\x31\x45\x31"                             // correction M
            .self::GS.'(k'.$pL.$pH."\x31\x50\x30".$data                    // données
            .self::GS."(k\x03\x00\x31\x51\x30";                            // impression

        return $this;
    }

    /** Coupe partielle avec avance (GS V 66 n). Ignorée par les imprimantes sans massicot. */
    public function cut(): self
    {
        $this->buffer .= self::GS.'V'.chr(66).chr(3);

        return $this;
    }

    /** Impulsion d'ouverture du tiroir (ESC p m t1 t2) sur le connecteur RJ11/RJ12 de l'imprimante. */
    public function pulseDrawer(int $pin = 0): self
    {
        $this->buffer .= self::ESC.'p'.chr($pin === 1 ? 1 : 0).chr(25).chr(250);

        return $this;
    }

    public function bytes(): string
    {
        return $this->buffer;
    }

    public static function toCp858(string $utf8): string
    {
        // Espaces insécables (format fr-FR des montants) → espace normal.
        $utf8 = str_replace(["\u{202F}", "\u{00A0}"], ' ', $utf8);
        $converted = @iconv('UTF-8', 'CP858//TRANSLIT', $utf8);

        return $converted === false ? (string) iconv('UTF-8', 'ASCII//TRANSLIT', $utf8) : $converted;
    }
}
