<?php

declare(strict_types=1);

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Billing\Console\ProcessSubscriptions;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Core\Contracts\PlanGuard;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

final class BillingServiceProvider extends ServiceProvider
{
    public const string USAGE_COUNTERS_TAG = 'kori.usage_counters';

    public function register(): void
    {
        $this->app->singleton(PlanGuard::class, PlanLimits::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ProcessSubscriptions::class, InstallDefaultPlans::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('kori:subscriptions:process')->dailyAt('02:00')->withoutOverlapping();
        });
    }
}
