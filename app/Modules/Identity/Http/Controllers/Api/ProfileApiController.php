<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Services\AccountPresenter;
use App\Modules\Messaging\Notifications\PasswordChangedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class ProfileApiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item(AccountPresenter::user($user));
    }

    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email', $user->email)))]);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ], [], ['name' => 'nom', 'email' => 'e-mail']);
        $user->fill($data)->save();

        return ApiResponse::item(AccountPresenter::user($user));
    }

    public function password(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);
        $user->forceFill(['password' => $data['password']])->save();
        $user->notify(new PasswordChangedNotification);

        return ApiResponse::message('Mot de passe modifié.');
    }
}
