<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

/**
 * Gestion des membres : R-ROL-03, R-ROL-04, R-ROL-05, R-ROL-06.
 */
final readonly class ManageMembers
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Ajoute un membre. Si l'e-mail correspond à un compte existant, ce compte est rattaché
     * (son mot de passe n'est pas modifié) ; sinon un compte est créé avec le mot de passe provisoire.
     *
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function add(Company $company, Role $actorRole, array $data): Membership
    {
        $role = Role::from($data['role']);
        $this->assertCanAssign($actorRole, $role);

        return DB::transaction(function () use ($company, $data, $role): Membership {
            $email = mb_strtolower(trim($data['email']));
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                if (empty($data['password'])) {
                    throw BusinessRuleViolation::of('R-ROL-01', 'password', 'Un mot de passe provisoire est requis pour un nouveau compte.');
                }
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $email,
                    'password' => $data['password'],
                    'current_company_id' => $company->id,
                ]);
            } elseif ($company->memberships()->where('user_id', $user->id)->exists()) {
                throw BusinessRuleViolation::of('R-ROL-01', 'email', 'Cette personne est déjà membre de l\'entreprise.');
            }

            $membership = Membership::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'role' => $role,
                'is_active' => true,
            ]);

            $this->audit->log('member.added', $user, ['role' => $role->value]);

            return $membership;
        });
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
