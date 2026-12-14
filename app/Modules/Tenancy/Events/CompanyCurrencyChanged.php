<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Events;

use App\Modules\Core\Enums\Currency;
use App\Modules\Tenancy\Models\Company;
use Illuminate\Foundation\Events\Dispatchable;

final class CompanyCurrencyChanged
{
    use Dispatchable;

    public function __construct(
        public readonly Company $company,
        public readonly Currency $currency,
    ) {}
}
