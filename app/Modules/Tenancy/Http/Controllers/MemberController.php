<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Actions\ManageMembers;
use App\Modules\Tenancy\Http\Requests\AddMemberRequest;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class MemberController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(Request $request): Response
    {
        $company = $this->current->getOrFail();
        /** @var User $viewer */
        $viewer = $request->user();

        $members = $company->memberships()
            ->with('user')
            ->get()
            ->sortBy(fn (Membership $m) => [$m->is_active ? 0 : 1, mb_strtolower($m->user->name)])
            ->map(fn (Membership $m) => [
                'uuid' => $m->uuid,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
                'is_active' => $m->is_active,
                'is_self' => $m->user_id === $viewer->id,
                'joined_at' => $m->created_at->toIso8601String(),
            ])
            ->values()
            ->all();

        $actorRole = $this->role();

        $invitations = Invitation::query()->pending()->orderByDesc('created_at')->get()
            ->map(fn (Invitation $i) => [
                'uuid' => $i->uuid,
                'name' => $i->name,
                'email' => $i->email,
                'role_label' => $i->role->label(),
                'expires_at' => $i->expires_at->toIso8601String(),
            ])->all();

        return Inertia::render('Members/Index', [
            'members' => $members,
            'invitations' => $invitations,
            'usage' => app(PlanLimits::class)->usageSummary($company)['users'],
            'roles' => array_values(array_filter(
                Role::options(),
                fn (array $r) => $r['value'] !== Role::Owner->value || $actorRole === Role::Owner,
            )),
            'can' => ['manage' => Gate::allows('members.manage')],
        ]);
    }

    public function store(AddMemberRequest $request, ManageMembers $action): RedirectResponse
    {
        /** @var array{name: string, email: string, role: string, password?: string|null} $data */
        $data = $request->validated();
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->add($this->current->getOrFail(), $this->role(), $data, $actor);

        return back()->with('success', $result instanceof Invitation
            ? 'Invitation envoyée à '.$result->email.'.'
            : $result->user->name.' a été ajouté(e) à l\'entreprise.');
    }

    public function revokeInvitation(Invitation $invitation, ManageMembers $action): RedirectResponse
    {
        $action->revokeInvitation($invitation);

        return back()->with('success', 'Invitation annulée.');
    }

    public function updateRole(Request $request, Membership $member, ManageMembers $action): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]], [], ['role' => 'rôle']);
        /** @var User $actor */
        $actor = $request->user();

        $action->changeRole($member, $actor, $this->role(), Role::from((string) $data['role']));

        return back()->with('success', 'Le rôle de '.$member->user->name.' a été modifié.');
    }

    public function toggle(Request $request, Membership $member, ManageMembers $action): RedirectResponse
    {
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        /** @var User $actor */
        $actor = $request->user();

        $action->setActive($member, $actor, $this->role(), $active);

        return back()->with('success', $active ? 'Accès réactivé.' : 'Accès désactivé.');
    }

    private function role(): Role
    {
        return $this->current->role() ?? abort(403);
    }
}
