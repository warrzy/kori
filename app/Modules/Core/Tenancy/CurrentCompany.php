<?php

declare(strict_types=1);

namespace App\Modules\Core\Tenancy;

use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;

/**
 * Entreprise active pour la requête en cours (R-ENT-01).
 * Enregistrée comme « scoped singleton » : réinitialisée à chaque requête / job.
 */
final class CurrentCompany
{
    private ?Company $company = null;

    private ?Membership $membership = null;

    public function set(Company $company, ?Membership $membership = null): void
    {
        $this->company = $company;
        $this->membership = $membership;
    }

    public function clear(): void
    {
        $this->company = null;
        $this->membership = null;
    }

    public function get(): ?Company
    {
        return $this->company;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function check(): bool
    {
        return $this->company !== null;
    }

    public function getOrFail(): Company
    {
        return $this->company ?? throw new MissingCompanyContext;
    }

    public function membership(): ?Membership
    {
        return $this->membership;
    }

    public function role(): ?Role
    {
        return $this->membership?->role;
    }

    public function can(Permission $permission): bool
    {
        return $this->role()?->can($permission) ?? false;
    }

    /**
     * Exécute un traitement dans le contexte d'une entreprise (console, seeders, tests).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Company $company, callable $callback, ?Membership $membership = null): mixed
    {
        $previous = [$this->company, $this->membership];
        $this->set($company, $membership);

        try {
            return $callback();
        } finally {
            [$this->company, $this->membership] = $previous;
        }
    }
}
