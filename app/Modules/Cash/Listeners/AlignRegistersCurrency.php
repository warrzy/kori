<?php

declare(strict_types=1);

namespace App\Modules\Cash\Listeners;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Tenancy\Events\CompanyCurrencyChanged;

/**
 * Les caisses (sans session, cf. R-ENT-04) suivent la devise de l'entreprise.
 */
final class AlignRegistersCurrency
{
    public function handle(CompanyCurrencyChanged $event): void
    {
        CashRegister::query()->withoutGlobalScopes()
            ->where('company_id', $event->company->id)
            ->update(['currency' => $event->currency->value]);
    }
}
