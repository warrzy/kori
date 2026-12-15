<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Events;

use App\Modules\CashMovements\Models\CashMovement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CashMovementReversed
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CashMovement $reversal,
        public CashMovement $original,
    ) {}
}
