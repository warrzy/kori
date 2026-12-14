<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Contracts\CurrencyChangeGuard;
use App\Modules\Tenancy\Models\Company;

/**
 * R-ENT-04 : dès qu'une session de caisse existe, la devise est figée.
 */
final class CashCurrencyGuard implements CurrencyChangeGuard
{
    public function blocksCurrencyChange(Company $company): bool
    {
        return CashSession::query()->withoutGlobalScopes()->where('company_id', $company->id)->exists();
    }
}
