<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Providers;

use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Hardware\Contracts\HardwareManagerInterface;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Hardware\Services\HardwareManager;
use App\Modules\Hardware\Services\TerminalsUsageCounter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Matériel POS (fondations). Voir docs/POS_HARDWARE_ARCHITECTURE.md.
 */
final class HardwareServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(HardwareManagerInterface::class, HardwareManager::class);
        $this->app->tag([TerminalsUsageCounter::class], BillingServiceProvider::USAGE_COUNTERS_TAG);
    }

    public function boot(): void
    {
        // Scope d'entreprise actif : un terminal d'une autre entreprise donne 404.
        Route::model('terminal', PosTerminal::class);

        // Codes à 8 caractères (32^8) : limiter fortement les essais par adresse IP.
        RateLimiter::for('terminal-pair', fn (Request $request) => Limit::perMinute(5)->by('pair|'.$request->ip()));

        if (! $this->app->routesAreCached()) {
            Route::prefix('api/v1/terminal')->middleware('api')->group(__DIR__.'/../terminal-api.php');
        }
    }
}
