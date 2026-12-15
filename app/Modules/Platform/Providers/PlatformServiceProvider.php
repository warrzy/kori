<?php

declare(strict_types=1);

namespace App\Modules\Platform\Providers;

use App\Modules\Platform\Console\MakePlatformAdmin;
use App\Modules\Platform\Services\PlatformMonitor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PlatformServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::group([], __DIR__.'/../routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([MakePlatformAdmin::class]);
        }

        // Battement du planificateur : supervisé dans /super-admin/monitoring.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(fn () => Cache::forever(PlatformMonitor::HEARTBEAT_KEY, time()))->everyMinute()->name('kori:heartbeat');
        });
    }
}
