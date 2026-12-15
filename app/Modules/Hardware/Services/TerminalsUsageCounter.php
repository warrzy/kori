<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Services;

use App\Modules\Core\Contracts\UsageCounter;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Tenancy\Models\Company;

/** Terminaux non révoqués (licences par terminal). */
final class TerminalsUsageCounter implements UsageCounter
{
    public function limit(): string
    {
        return 'terminals';
    }

    public function count(Company $company): int
    {
        return PosTerminal::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('status', '!=', PosTerminal::STATUS_REVOKED)->count();
    }
}
