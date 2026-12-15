<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

/**
 * Balance électronique. Usage commercial soumis aux exigences métrologiques du pays.
 */
interface ScaleInterface
{
    /** Poids net stable en grammes ; null si instable ou indisponible. */
    public function weightGrams(): ?int;

    public function tare(): bool;
}
