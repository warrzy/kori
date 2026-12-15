<?php

declare(strict_types=1);

namespace App\Modules\Identity\Services;

use App\Models\User;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Tenancy\Models\Membership;

/**
 * Représentation du compte partagée par le web et l'API (R-API-01).
 */
final class AccountPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'marketing_consent' => $user->marketing_consent_at !== null,
            'current_company' => $user->currentCompany?->uuid,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function companies(User $user): array
    {
        return $user->memberships()->where('is_active', true)->with('company')->get()
            ->map(fn (Membership $m) => [
                'uuid' => $m->company->uuid,
                'name' => $m->company->name,
                'country' => $m->company->country->value,
                'currency' => $m->company->currency->value,
                'status' => $m->company->status,
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
                'permissions' => array_values(array_map(fn (Permission $p) => $p->value, $m->role->permissions())),
            ])->values()->all();
    }
}
