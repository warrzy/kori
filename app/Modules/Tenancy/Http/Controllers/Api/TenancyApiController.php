<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Identity\Services\AccountPresenter;
use App\Modules\Tenancy\Actions\ManageMembers;
use App\Modules\Tenancy\Actions\UpdateCompanySettings;
use App\Modules\Tenancy\Http\Requests\AddMemberRequest;
use App\Modules\Tenancy\Http\Requests\CompanySettingsRequest;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Entreprises, membres, rôles et permissions (API v1). Mêmes actions que le web (R-API-01).
 */
final class TenancyApiController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function companies(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item(AccountPresenter::companies($user));
    }

    public function currentCompany(PlanLimits $plans): JsonResponse
    {
        $company = $this->current->getOrFail();

        return ApiResponse::item(self::company($company), meta: [
            'role' => $this->current->role()?->value,
            'permissions' => array_values(array_map(fn (Permission $p) => $p->value, array_filter(Permission::cases(), fn (Permission $p) => $this->current->can($p)))),
            'subscription' => $this->current->can(Permission::CompanyManage) ? $plans->currentSubscription($company)?->toPresentation() : null,
            'currency_locked' => UpdateCompanySettings::currencyLocked($company),
        ]);
    }

    public function updateCompany(CompanySettingsRequest $request, UpdateCompanySettings $action): JsonResponse
    {
        Gate::authorize(Permission::CompanyManage->value);

        return ApiResponse::item(self::company($action->handle($this->current->getOrFail(), $request->validated())));
    }

    public function members(): JsonResponse
    {
        Gate::authorize(Permission::MembersView->value);
        $company = $this->current->getOrFail();

        return ApiResponse::item(
            $company->memberships()->with('user')->orderBy('id')->get()->map(fn (Membership $m) => self::member($m))->values()->all(),
            meta: [
                'invitations' => Invitation::query()->pending()->get()->map(fn (Invitation $i) => [
                    'uuid' => $i->uuid, 'name' => $i->name, 'email' => $i->email, 'role' => $i->role->value,
                    'expires_at' => $i->expires_at->toIso8601String(),
                ])->all(),
            ],
        );
    }

    public function addMember(AddMemberRequest $request, ManageMembers $action): JsonResponse
    {
        Gate::authorize(Permission::MembersManage->value);
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, email: string, role: string, password?: string|null} $data */
        $data = $request->validated();
        $result = $action->add($this->current->getOrFail(), $this->role(), $data, $actor);

        return $result instanceof Invitation
            ? ApiResponse::item(['invitation' => ['uuid' => $result->uuid, 'email' => $result->email, 'role' => $result->role->value, 'expires_at' => $result->expires_at->toIso8601String()]], 202)
            : ApiResponse::item(self::member($result->load('user')), 201);
    }

    public function updateRole(Request $request, Membership $member, ManageMembers $action): JsonResponse
    {
        Gate::authorize(Permission::MembersManage->value);
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]], [], ['role' => 'rôle']);
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::item(self::member($action->changeRole($member, $actor, $this->role(), Role::from((string) $data['role']))));
    }

    public function updateStatus(Request $request, Membership $member, ManageMembers $action): JsonResponse
    {
        Gate::authorize(Permission::MembersManage->value);
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::item(self::member($action->setActive($member, $actor, $this->role(), $active)->load('user')));
    }

    public function revokeInvitation(Invitation $invitation, ManageMembers $action): JsonResponse
    {
        Gate::authorize(Permission::MembersManage->value);
        $action->revokeInvitation($invitation);

        return ApiResponse::message('Invitation annulée.');
    }

    /** Matrice rôles × permissions (R-ROL-02). */
    public function roles(): JsonResponse
    {
        return ApiResponse::item(array_map(fn (Role $r) => [
            'value' => $r->value,
            'label' => $r->label(),
            'permissions' => array_values(array_map(fn (Permission $p) => $p->value, $r->permissions())),
        ], Role::cases()), meta: ['permissions' => array_map(fn (Permission $p) => $p->value, Permission::cases())]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function company(Company $company): array
    {
        return [
            'uuid' => $company->uuid,
            'name' => $company->name,
            'legal_form' => $company->legal_form,
            'country' => $company->country->value,
            'currency' => $company->currency->value,
            'timezone' => $company->timezone,
            'status' => $company->status,
            'rccm' => $company->rccm,
            'tax_id' => $company->tax_id,
            'address' => $company->address,
            'city' => $company->city,
            'phone' => $company->phone,
            'email' => $company->email,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function member(Membership $m): array
    {
        return [
            'uuid' => $m->uuid,
            'name' => $m->user->name,
            'email' => $m->user->email,
            'role' => $m->role->value,
            'role_label' => $m->role->label(),
            'is_active' => $m->is_active,
            'joined_at' => $m->created_at->toIso8601String(),
        ];
    }

    private function role(): Role
    {
        return $this->current->role() ?? abort(403);
    }
}
