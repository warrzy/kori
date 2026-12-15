<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Marketing\Jobs\SyncMarketingConsent;
use App\Modules\Messaging\Notifications\PasswordChangedNotification;
use App\Modules\Messaging\Services\NotificationPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

final class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $company = app(CurrentCompany::class)->get();
        $preferences = app(NotificationPreferences::class);

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified' => $user->email_verified_at !== null,
                'marketing_consent' => $user->marketing_consent_at !== null,
            ],
            'notifications' => $company === null ? [] : array_map(
                fn (string $type, bool $enabled) => ['type' => $type, 'label' => NotificationPreferences::types()[$type]['label'], 'enabled' => $enabled],
                array_keys($values = $preferences->forUser($user->id, $company->id)),
                array_values($values),
            ),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ], [], ['name' => 'nom', 'email' => 'e-mail']);

        $user->fill($data)->save();

        return back()->with('success', 'Votre profil est enregistré.');
    }

    public function password(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);

        $user->forceFill(['password' => $data['password']])->save();
        $user->notify(new PasswordChangedNotification);

        return back()->with('success', 'Votre mot de passe a été modifié.');
    }

    /** Préférences de notification pour l'entreprise active (R-MSG-05). */
    public function notifications(Request $request, NotificationPreferences $preferences): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate(['preferences' => ['required', 'array'], 'preferences.*' => ['boolean']]);
        /** @var array<string, bool> $values */
        $values = $data['preferences'];
        $preferences->save($user->id, app(CurrentCompany::class)->getOrFail()->id, $values);

        return back()->with('success', 'Vos préférences de notification sont enregistrées.');
    }

    /** Consentement marketing explicite et révocable (R-MSG-07). */
    public function marketing(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $consent = (bool) $request->validate(['consent' => ['required', 'boolean']])['consent'];
        $user->forceFill(['marketing_consent_at' => $consent ? now() : null])->save();
        SyncMarketingConsent::dispatch($user->id);

        return back()->with('success', $consent ? 'Vous recevrez les actualités KORI CAISSE.' : 'Vous ne recevrez plus les actualités KORI CAISSE.');
    }
}
