<?php

declare(strict_types=1);

namespace App\Modules\Cash\Providers;

use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Cash\Listeners\AlignRegistersCurrency;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Policies\CashRegisterPolicy;
use App\Modules\Cash\Policies\CashSessionPolicy;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Cash\Services\CashCurrencyGuard;
use App\Modules\Cash\Services\RegistersUsageCounter;
use App\Modules\Tenancy\Events\CompanyCurrencyChanged;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CashServiceProvider extends ServiceProvider
{
    /** Tag des contributeurs au solde théorique (LOT 02+). */
    public const string BALANCE_PROVIDERS_TAG = 'kori.cash_balance_providers';

    public function register(): void
    {
        $this->app->bind(CashBalanceCalculator::class, fn (Application $app) => new CashBalanceCalculator(
            $app->tagged(self::BALANCE_PROVIDERS_TAG),
        ));

        $this->app->tag([CashCurrencyGuard::class], TenancyServiceProvider::CURRENCY_GUARDS_TAG);
        $this->app->tag([RegistersUsageCounter::class], BillingServiceProvider::USAGE_COUNTERS_TAG);
    }

    public function boot(): void
    {
        Gate::policy(CashRegister::class, CashRegisterPolicy::class);
        Gate::policy(CashSession::class, CashSessionPolicy::class);

        // Liaisons explicites : le scope d'entreprise s'applique, une ressource
        // d'une autre entreprise donne donc 404 (R-ENT-02).
        Route::model('register', CashRegister::class);
        Route::model('session', CashSession::class);

        Event::listen(CompanyCurrencyChanged::class, AlignRegistersCurrency::class);
    }
}
