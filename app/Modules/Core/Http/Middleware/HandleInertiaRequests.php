<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use App\Models\User;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Données partagées avec toutes les pages. Les permissions servent uniquement
     * à l'affichage : le backend reste l'unique garant (policies).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'url' => rtrim((string) config('app.url'), '/'),
                // Affichage nav uniquement : le backend refuse toujours le simulateur en production.
                'environment' => app()->environment(),
                'simulator_available' => ! app()->isProduction(),
            ],
            // Fermeture : évaluée au rendu, après le middleware « company ».
            'auth' => fn (): array => $this->auth($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'warning' => fn () => $request->session()->get('warning'),
                'error' => fn () => $request->session()->get('error'),
                'integration_secret' => fn () => $request->session()->get('integration_secret'),
                'integration_uuid' => fn () => $request->session()->get('integration_uuid'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auth(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $current = app(CurrentCompany::class);
        $company = $current->get();

        return [
            'user' => $user !== null ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ] : null,
            'company' => $company !== null ? [
                'uuid' => $company->uuid,
                'name' => $company->name,
                'country' => $company->country->value,
                'currency' => $company->currency->value,
                'currency_symbol' => $company->currency->symbol(),
                'currency_decimals' => $company->currency->decimals(),
                'timezone' => $company->timezone,
            ] : null,
            'role' => $current->role() !== null ? [
                'value' => $current->role()->value,
                'label' => $current->role()->label(),
            ] : null,
            'permissions' => $company !== null
                ? array_values(array_map(fn (Permission $p) => $p->value, array_filter(Permission::cases(), fn (Permission $p) => $current->can($p))))
                : [],
            'companies' => $user !== null && $company !== null
                ? $user->memberships()->where('is_active', true)->with('company')->get()
                    ->map(fn (Membership $m) => ['uuid' => $m->company->uuid, 'name' => $m->company->name, 'role' => $m->role->label()])
                    ->values()->all()
                : [],
        ];
    }
}
