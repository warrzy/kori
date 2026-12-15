<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Contracts\PlanGuard;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Messaging\Notifications\InvitationAcceptedNotification;
use App\Modules\Messaging\Notifications\InvitationNotification;
use App\Modules\Messaging\Notifications\MemberAddedNotification;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Gestion des membres : R-ROL-03, R-ROL-04, R-ROL-05, R-ROL-06.
 */
final readonly class ManageMembers
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Ajoute un membre (R-ROL-01, R-ABO-03) :
     *  - compte existant : rattachement immédiat + e-mail d'information ;
     *  - nouveau compte avec mot de passe provisoire : création directe (comportement du LOT 01) ;
     *  - nouveau compte sans mot de passe : invitation par e-mail (lien valable 7 jours).
     *
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function add(Company $company, Role $actorRole, array $data, ?User $actor = null): Membership|Invitation
    {
        $role = Role::from($data['role']);
        $this->assertCanAssign($actorRole, $role);
        $email = mb_strtolower(trim($data['email']));

        $existing = User::query()->where('email', $email)->first();
        if ($existing !== null && $company->memberships()->where('user_id', $existing->id)->exists()) {
            throw BusinessRuleViolation::of('R-ROL-01', 'email', 'Cette personne est déjà membre de l\'entreprise.');
        }
        if (Invitation::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('email', $email)->pending()->exists()) {
            throw BusinessRuleViolation::of('R-ROL-01', 'email', 'Une invitation est déjà en attente pour cette adresse.');
        }
        app(PlanGuard::class)->assertCanAdd($company, 'users', 'email'); // R-ABO-03

        if ($existing === null && empty($data['password'])) {
            return $this->invite($company, $role, $data['name'], $email, $actor);
        }

        $membership = DB::transaction(function () use ($company, $data, $role, $email, $existing): Membership {
            $user = $existing ?? User::create([
                'name' => $data['name'],
                'email' => $email,
                'password' => (string) $data['password'],
                'current_company_id' => $company->id,
            ]);

            $membership = Membership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role' => $role,
                'is_active' => true,
            ]);
            $membership->setRelation('user', $user);

            $this->audit->log('member.added', $user, ['role' => $role->value]);

            return $membership;
        });

        if ($existing !== null) {
            $existing->notify(new MemberAddedNotification($company->id, $company->name, $role->label(), $membership->uuid));
        }

        return $membership;
    }

    public function invite(Company $company, Role $role, string $name, string $email, ?User $actor): Invitation
    {
        $token = Str::random(48);

        $invitation = new Invitation([
            'invited_by' => $actor?->id,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'token_hash' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(Invitation::VALIDITY_DAYS),
        ]);
        $invitation->setAttribute('company_id', $company->id);
        $invitation->save();

        $this->audit->log('member.invited', $invitation, ['email' => $email, 'role' => $role->value], $company, $actor);

        Notification::route('mail', $email)->notify(new InvitationNotification(
            $company->id, $company->name, $role->label(), $actor !== null ? $actor->name : 'Votre administrateur', $invitation->uuid, $token,
        ));

        return $invitation;
    }

    public function revokeInvitation(Invitation $invitation): void
    {
        if ($invitation->isPending()) {
            $invitation->forceFill(['revoked_at' => now()])->save();
            $this->audit->log('member.invitation_revoked', $invitation, ['email' => $invitation->email]);
        }
    }

    /**
     * Acceptation d'une invitation : création du compte (adresse vérifiée par le lien) ou rattachement.
     */
    public function acceptInvitation(Invitation $invitation, ?User $current, ?string $name, ?string $password): User
    {
        if (! $invitation->isPending()) {
            throw BusinessRuleViolation::of('R-ROL-01', 'invitation', 'Cette invitation a expiré ou a déjà été utilisée.');
        }

        /** @var Company $company */
        $company = Company::query()->findOrFail($invitation->company_id);

        $user = DB::transaction(function () use ($invitation, $current, $name, $password, $company): User {
            $user = $current ?? User::query()->where('email', $invitation->email)->first();
            if ($user === null) {
                $user = User::create([
                    'name' => $name ?: $invitation->name,
                    'email' => $invitation->email,
                    'password' => (string) $password,
                    'current_company_id' => $company->id,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            if (! $company->memberships()->where('user_id', $user->id)->exists()) {
                Membership::create(['company_id' => $company->id, 'user_id' => $user->id, 'role' => $invitation->role, 'is_active' => true]);
            }
            $user->forceFill(['current_company_id' => $company->id])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            $this->audit->log('member.invitation_accepted', $user, ['role' => $invitation->role->value], $company, $user);

            return $user;
        });

        $inviter = $invitation->invited_by !== null ? User::query()->find($invitation->invited_by) : null;
        $inviter?->notify(new InvitationAcceptedNotification($company->id, $company->name, $user->name, $invitation->uuid));

        return $user;
    }

    public function changeRole(Membership $membership, User $actor, Role $actorRole, Role $newRole): Membership
    {
        $this->assertNotSelf($membership, $actor);
        $this->assertCanAssign($actorRole, $newRole);
        // R-ROL-03 : retirer le rôle propriétaire est réservé à un propriétaire.
        if ($membership->role === Role::Owner && $actorRole !== Role::Owner) {
            throw BusinessRuleViolation::of('R-ROL-03', 'role', 'Seul un propriétaire peut modifier le rôle d\'un autre propriétaire.');
        }

        return DB::transaction(function () use ($membership, $newRole): Membership {
            $locked = $this->lockMemberships($membership);
            if ($locked->role === Role::Owner && $newRole !== Role::Owner) {
                $this->assertAnotherActiveOwner($locked);
            }

            $previous = $locked->role;
            $locked->role = $newRole;
            $locked->save();

            $this->audit->log('member.role_changed', $locked->user, ['from' => $previous->value, 'to' => $newRole->value]);

            return $locked;
        });
    }

    public function setActive(Membership $membership, User $actor, Role $actorRole, bool $active): Membership
    {
        $this->assertNotSelf($membership, $actor);
        if ($membership->role === Role::Owner && $actorRole !== Role::Owner) {
            throw BusinessRuleViolation::of('R-ROL-03', 'member', 'Seul un propriétaire peut désactiver un autre propriétaire.');
        }

        return DB::transaction(function () use ($membership, $active): Membership {
            $locked = $this->lockMemberships($membership);
            if (! $active && $locked->role === Role::Owner) {
                $this->assertAnotherActiveOwner($locked);
            }
            if ($locked->is_active === $active) {
                return $locked;
            }

            $locked->is_active = $active;
            $locked->save();

            $this->audit->log($active ? 'member.reactivated' : 'member.deactivated', $locked->user);

            return $locked;
        });
    }

    private function assertCanAssign(Role $actorRole, Role $role): void
    {
        if ($role === Role::Owner && $actorRole !== Role::Owner) {
            throw BusinessRuleViolation::of('R-ROL-03', 'role', 'Seul un propriétaire peut attribuer le rôle propriétaire.');
        }
    }

    private function assertNotSelf(Membership $membership, User $actor): void
    {
        if ($membership->user_id === $actor->id) {
            throw BusinessRuleViolation::of('R-ROL-05', 'member', 'Vous ne pouvez pas modifier votre propre accès.');
        }
    }

    private function assertAnotherActiveOwner(Membership $membership): void
    {
        $others = Membership::query()
            ->where('company_id', $membership->company_id)
            ->where('role', Role::Owner->value)
            ->where('is_active', true)
            ->whereKeyNot($membership->id)
            ->count();

        if ($others === 0) {
            throw BusinessRuleViolation::of('R-ROL-04', 'role', 'L\'entreprise doit conserver au moins un propriétaire actif.');
        }
    }

    /**
     * Verrouille les adhésions de l'entreprise pour sérialiser les contrôles R-ROL-04.
     */
    private function lockMemberships(Membership $membership): Membership
    {
        Membership::query()->where('company_id', $membership->company_id)->lockForUpdate()->get(['id']);

        /** @var Membership */
        return Membership::query()->with('user')->findOrFail($membership->id);
    }
}
