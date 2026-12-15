<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use App\Modules\Tenancy\Models\Company;
use Illuminate\Foundation\Events\Dispatchable;

final class SubscriptionSuspended
{
    use Dispatchable;

    public function __construct(
        public readonly Company $company,
        public readonly string $reason,
    ) {}
}
