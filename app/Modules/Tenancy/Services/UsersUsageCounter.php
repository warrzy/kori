<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Services;

use App\Modules\Core\Contracts\UsageCounter;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;

/**
 * R-ABO-03 : membres actifs + invitations en attente.
 */
final class UsersUsageCounter implements UsageCounter
{
    public function limit(): string
    {
        return 'users';
    }

    public function count(Company $company): int
    {
        return Membership::query()->where('company_id', $company->id)->where('is_active', true)->count()
            + Invitation::query()->withoutGlobalScopes()->where('company_id', $company->id)->pending()->count();
    }
}
