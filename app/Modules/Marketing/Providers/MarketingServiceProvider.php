<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Providers;

use App\Modules\Marketing\Services\MailerLiteClient;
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
        if (! $this->app->routesAreCached()) {
            // Site public : hors groupe auth/company (R-MKT-01).
            Route::middleware('web')->group(__DIR__.'/../public-routes.php');
        }
    }
}
