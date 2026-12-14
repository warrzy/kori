<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Identity\Http\Requests\RegistrationRequest;
use App\Modules\Tenancy\Actions\CreateCompanyWithOwner;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class RegistrationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'countries' => OhadaCountry::options(),
        ]);
    }

    public function store(RegistrationRequest $request, CreateCompanyWithOwner $action): RedirectResponse
    {
        /** @var array{name: string, email: string, password: string, company_name: string, country: string} $data */
        $data = $request->safe()->only(['name', 'email', 'password', 'company_name', 'country']);
        $user = $action->handle($data);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard')->with('success', 'Bienvenue sur KORI ! Créez votre première caisse pour commencer.');
    }
}
