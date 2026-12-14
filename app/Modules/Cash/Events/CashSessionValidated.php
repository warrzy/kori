<?php

declare(strict_types=1);

namespace App\Modules\Cash\Events;

use App\Modules\Cash\Models\CashSession;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Événement de domaine, émis après validation de la transaction.
 * Consommateurs prévus : comptabilité SYSCOHADA (LOT 09), synchronisation (LOT 11).
 */
final class CashSessionValidated
{
    use Dispatchable;

    public function __construct(public readonly CashSession $session) {}
}
