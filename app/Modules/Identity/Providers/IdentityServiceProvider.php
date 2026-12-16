<?php

declare(strict_types=1);

namespace App\Modules\Identity\Providers;

use App\Modules\Identity\Listeners\RecordLogin;
use App\Modules\Identity\Models\PersonalAccessToken;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

final class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        Event::listen(Login::class, RecordLogin::class);

        // Limiteurs nommés et indépendants : « throttle:N,1 » partage un seul compteur par IP
        // entre toutes les routes, si bien que des inscriptions bloquaient « mot de passe oublié »
        // (et, derrière une même box, un caissier pouvait bloquer ses collègues).
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(10)->by('registration|'.$request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(3)->by('password-reset|'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('password-reset|'.$request->ip()),
        ]);
        // Réinitialisation avec jeton (POST) — compteur distinct du formulaire « e-mail ».
        RateLimiter::for('password-update', fn (Request $request) => Limit::perMinute(6)->by('password-update|'.$request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(10)->by('api-login|'.$request->ip()));

        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->group(__DIR__.'/../routes.php');
            Route::prefix('api/v1')->middleware('api')->group(__DIR__.'/../api.php');
        }
    }
}
