<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Providers;

use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Services\UsersUsageCounter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    /** Gardiens du changement de devise (R-ENT-04). */
    public const string CURRENCY_GUARDS_TAG = 'kori.currency_guards';

    public function register(): void
    {
        $this->app->tag([UsersUsageCounter::class], BillingServiceProvider::USAGE_COUNTERS_TAG);
    }

    public function boot(): void
    {
        // Routes publiques (acceptation d'invitation), hors groupe « company ».
        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->group(__DIR__.'/../public-routes.php');
        }

        Route::bind('invitation', fn (string $value): Invitation => Invitation::query()
            ->where('company_id', $this->app->make(CurrentCompany::class)->getOrFail()->id)
            ->where('uuid', $value)
            ->firstOrFail());

        // Une adhésion n'est résolue que dans l'entreprise active (R-ENT-02).
        Route::bind('member', fn (string $value): Membership => Membership::query()
            ->where('company_id', $this->app->make(CurrentCompany::class)->getOrFail()->id)
            ->where('uuid', $value)
            ->with('user')
            ->firstOrFail());
    }
}
