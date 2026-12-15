<?php

declare(strict_types=1);

namespace App\Modules\Cash\Services;

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Contracts\UsageCounter;
use App\Modules\Tenancy\Models\Company;

/**
 * R-ABO-03 : caisses actives de l'entreprise.
 */
final class RegistersUsageCounter implements UsageCounter
{
    public function limit(): string
    {
        return 'registers';
    }

    public function count(Company $company): int
    {
        return CashRegister::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('is_active', true)->count();
    }
}
