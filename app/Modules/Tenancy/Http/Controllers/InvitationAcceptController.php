<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tenancy\Actions\ManageMembers;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

final class InvitationAcceptController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = $this->find($token);
        /** @var Company $company */
        $company = Company::query()->findOrFail($invitation->company_id);
        $accountExists = User::query()->where('email', $invitation->email)->exists();

        return Inertia::render('Auth/AcceptInvitation', [
            'token' => $token,
            'invitation' => [
                'company' => $company->name,
                'role' => $invitation->role->label(),
                'email' => $invitation->email,
                'name' => $invitation->name,
                'pending' => $invitation->isPending(),
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ],
            'accountExists' => $accountExists,
            'signedInAs' => $request->user()?->email,
        ]);
    }

    public function accept(Request $request, string $token, ManageMembers $members): RedirectResponse
    {
        $invitation = $this->find($token);
        /** @var User|null $current */
        $current = $request->user();
        $accountExists = User::query()->where('email', $invitation->email)->exists();

        if ($accountExists) {
            // Compte existant : il faut être connecté avec la même adresse.
            if ($current === null || mb_strtolower($current->email) !== $invitation->email) {
                return to_route('login')->with('status', 'Connectez-vous avec '.$invitation->email.' puis rouvrez le lien d\'invitation.');
            }
            $user = $members->acceptInvitation($invitation, $current, null, null);
        } else {
            $data = $request->validate([
                'name' => ['required', 'string', 'min:2', 'max:255'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ], [], ['name' => 'nom complet', 'password' => 'mot de passe']);
            $user = $members->acceptInvitation($invitation, null, (string) $data['name'], (string) $data['password']);
            Auth::login($user);
            $request->session()->regenerate();
        }

        return to_route('dashboard')->with('success', 'Bienvenue ! Vous avez rejoint l\'entreprise.');
    }

    private function find(string $token): Invitation
    {
        /** @var Invitation */
        return Invitation::query()->withoutGlobalScopes()->where('token_hash', Invitation::hashToken($token))->firstOrFail();
    }
}
