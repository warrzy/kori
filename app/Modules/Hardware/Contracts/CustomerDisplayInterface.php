<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

use App\Modules\Hardware\Data\HardwareResult;

interface CustomerDisplayInterface
{
    /**
     * @param  list<string>  $lines  contenu public uniquement (jamais d'information interne)
     */
    public function show(array $lines): HardwareResult;

    public function clear(): HardwareResult;
}
