<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\UserDevice;
use App\Modules\Identity\Services\AccountPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Authentification API par jeton Sanctum, un jeton par appareil (R-API-02).
 */
final class AuthTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_id' => ['required', 'string', 'max:100'],
            'device_name' => ['required', 'string', 'max:150'],
            'platform' => ['nullable', Rule::in(UserDevice::PLATFORMS)],
            'app_version' => ['nullable', 'string', 'max:30'],
        ], [], ['email' => 'e-mail', 'password' => 'mot de passe', 'device_id' => 'identifiant d\'appareil', 'device_name' => 'nom de l\'appareil']);

        $key = 'api-login|'.mb_strtolower((string) $data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        /** @var User|null $user */
        $user = User::query()->where('email', mb_strtolower((string) $data['email']))->first();
        if ($user === null || ! Hash::check((string) $data['password'], $user->password)) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }
        RateLimiter::clear($key);

        $expiresAt = now()->addDays((int) config('kori.api.token_ttl_days', 90));

        [$token, $device] = DB::transaction(function () use ($user, $data, $request, $expiresAt): array {
            /** @var UserDevice|null $device */
            $device = $user->devices()->where('device_id', $data['device_id'])->first();
            // Un seul jeton actif par appareil : l'ancien est révoqué.
            if ($device?->token_id !== null) {
                PersonalAccessToken::query()->whereKey($device->token_id)->delete();
            }

            $token = $user->createToken((string) $data['device_name'], ['*'], $expiresAt);

            $device ??= new UserDevice(['device_id' => $data['device_id']]);
            $device->fill([
                'name' => $data['device_name'],
                'platform' => $data['platform'] ?? 'other',
                'app_version' => $data['app_version'] ?? null,
                'ip_address' => $request->ip(),
                'token_id' => $token->accessToken->getKey(),
                'last_used_at' => now(),
                'revoked_at' => null,
            ]);
            $device->user()->associate($user);
            $device->save();

            return [$token, $device];
        });

        return ApiResponse::item([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'device' => $device->toPresentation($token->accessToken->getKey()),
            'user' => AccountPresenter::user($user),
            'companies' => AccountPresenter::companies($user),
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item([
            'user' => AccountPresenter::user($user),
            'companies' => AccountPresenter::companies($user),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            UserDevice::query()->where('token_id', $token->getKey())->update(['revoked_at' => now(), 'token_id' => null]);
            $token->delete();
        }

        return ApiResponse::message('Déconnexion effectuée.');
    }

    public function devices(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $current = $user->currentAccessToken();
        $currentId = $current instanceof PersonalAccessToken ? (int) $current->getKey() : null;

        return ApiResponse::item($user->devices()->with('token')->orderByDesc('updated_at')->get()
            ->map(fn (UserDevice $d) => $d->toPresentation($currentId))->values()->all());
    }

    public function revokeDevice(Request $request, string $device): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UserDevice $model */
        $model = $user->devices()->where('uuid', $device)->firstOrFail(); // 404 pour l'appareil d'un autre utilisateur

        DB::transaction(function () use ($model): void {
            if ($model->token_id !== null) {
                PersonalAccessToken::query()->whereKey($model->token_id)->delete();
            }
            $model->forceFill(['revoked_at' => now(), 'token_id' => null])->save();
        });

        return ApiResponse::message('Appareil déconnecté.');
    }
}
