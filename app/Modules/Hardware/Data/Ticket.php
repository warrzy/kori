<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Data;

/**
 * Ticket indépendant de l'imprimante : rendu en texte (aperçu), ESC/POS ou PDF.
 */
final readonly class Ticket
{
    /**
     * @param  list<string>  $header
     * @param  list<array{0: string, 1: string}>  $lines  libellé / valeur alignée à droite
     * @param  list<array{0: string, 1: string}>  $totals
     * @param  list<string>  $footer
     */
    public function __construct(
        public string $title,
        public array $header = [],
        public array $lines = [],
        public array $totals = [],
        public array $footer = [],
        public bool $duplicate = false,
        public ?string $qrCode = null,
        public ?string $barcode = null,
        public bool $cut = true,
    ) {}

    public function asDuplicate(): self
    {
        return new self($this->title, $this->header, $this->lines, $this->totals, $this->footer, true, $this->qrCode, $this->barcode, $this->cut);
    }
}
