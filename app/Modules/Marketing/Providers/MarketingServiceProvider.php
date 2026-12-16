<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Providers;

use App\Modules\Marketing\Services\MailerLiteClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class MarketingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailerLiteClient::class);
    }

    public function boot(): void
    {
        // Limiteurs nommés (R-MKT-05, R-MKT-09) — éviter le compteur partagé throttle:N,1.
        RateLimiter::for('marketing-leads', fn (Request $request) => Limit::perMinute(8)->by('marketing-leads|'.$request->ip()));
        RateLimiter::for('marketing-subscribe-start', fn (Request $request) => Limit::perMinute(10)->by('marketing-subscribe-start|'.$request->ip()));
        RateLimiter::for('marketing-subscribe', fn (Request $request) => Limit::perMinute(20)->by('marketing-subscribe|'.$request->ip()));

        if (! $this->app->routesAreCached()) {
            // Site public : hors groupe auth/company (R-MKT-01).
            Route::middleware('web')->group(__DIR__.'/../public-routes.php');
        }
    }
}
