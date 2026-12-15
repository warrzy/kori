<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

/**
 * Lecteur de codes-barres. Côté navigateur, un lecteur USB HID se comporte comme un clavier
 * (voir resources/js/hardware) ; côté serveur, cette interface sert aux simulateurs et à l'agent.
 */
interface BarcodeScannerInterface
{
    /**
     * Symbologies prises en charge (EAN-8, EAN-13, UPC-A, CODE128, QR…).
     *
     * @return list<string>
     */
    public function symbologies(): array;

    /** Normalise et valide un code lu ; null si invalide. */
    public function decode(string $raw): ?string;
}
