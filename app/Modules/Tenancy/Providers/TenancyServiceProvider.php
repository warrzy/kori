<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Providers;

use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    /** Gardiens du changement de devise (R-ENT-04). */
    public const string CURRENCY_GUARDS_TAG = 'kori.currency_guards';

    public function boot(): void
    {
        // Une adhésion n'est résolue que dans l'entreprise active (R-ENT-02).
        Route::bind('member', fn (string $value): Membership => Membership::query()
            ->where('company_id', $this->app->make(CurrentCompany::class)->getOrFail()->id)
            ->where('uuid', $value)
            ->with('user')
            ->firstOrFail());
    }
}
