<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authentification renforcée (R-PLA-01) :
 *  1. double authentification TOTP configurée puis validée dans la session ;
 *  2. mot de passe reconfirmé depuis moins de 15 minutes.
 */
final class RequirePlatformSecondFactor
{
    public const string SESSION_2FA = 'platform.2fa_passed_at';

    public const string SESSION_CONFIRMED = 'platform.password_confirmed_at';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $session = $request->session();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('platform.security.setup');
        }

        $confirmed = (int) $session->get(self::SESSION_CONFIRMED, 0);
        $maxAge = 60 * (int) config('kori.platform.confirm_password_minutes', 15);
        if (! $session->has(self::SESSION_2FA) || time() - $confirmed > $maxAge) {
            $session->put('url.intended', $request->fullUrl());

            return redirect()->route('platform.security.challenge');
        }

        return $next($request);
    }
}
