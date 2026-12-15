<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Events;

use App\Models\User;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Foundation\Events\Dispatchable;

final class CompanyRegistered
{
    use Dispatchable;

    public function __construct(
        public readonly Company $company,
        public readonly User $owner,
    ) {}
}
