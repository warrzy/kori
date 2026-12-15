<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Http\Middleware\RequirePlatformSecondFactor;
use App\Modules\Platform\Services\PlatformAudit;
use App\Modules\Platform\Services\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Double authentification et reconfirmation du mot de passe de l'espace plateforme (R-PLA-01).
 */
final class SecurityController extends Controller
{
    private const string PENDING_SECRET = 'platform.pending_totp_secret';

    public function setup(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return to_route('platform.security.challenge');
        }

        $secret = $request->session()->get(self::PENDING_SECRET);
        if (! is_string($secret)) {
            $secret = Totp::generateSecret();
            $request->session()->put(self::PENDING_SECRET, $secret);
        }

        return Inertia::render('Platform/Security/Setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri($secret, $user->email),
        ]);
    }

    public function confirmSetup(Request $request, PlatformAudit $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string']], [], ['code' => 'code']);
        $secret = $request->session()->get(self::PENDING_SECRET);

        if (! is_string($secret) || ! Totp::verify($secret, (string) $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Code invalide. Vérifiez l\'heure de votre téléphone et réessayez.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget(self::PENDING_SECRET);
        $this->markPassed($request);
        $audit->log('platform.2fa_enabled', $user);

        return to_route('platform.dashboard')->with('success', 'Double authentification activée.');
    }

    public function challenge(): Response
    {
        return Inertia::render('Platform/Security/Challenge');
    }

    public function verify(Request $request, PlatformAudit $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['password' => ['required', 'string'], 'code' => ['required', 'string']], [], ['password' => 'mot de passe', 'code' => 'code']);

        $key = 'platform-2fa|'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        if (! Hash::check((string) $data['password'], $user->password) || ! Totp::verify((string) $user->two_factor_secret, (string) $data['code'])) {
            RateLimiter::hit($key, 300);
            $audit->log('platform.2fa_failed', $user);
            throw ValidationException::withMessages(['code' => 'Mot de passe ou code incorrect.']);
        }
        RateLimiter::clear($key);

        $this->markPassed($request);
        $audit->log('platform.2fa_passed', $user);

        return redirect()->intended(route('platform.dashboard'));
    }

    private function markPassed(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put(RequirePlatformSecondFactor::SESSION_2FA, time());
        $request->session()->put(RequirePlatformSecondFactor::SESSION_CONFIRMED, time());
    }
}
