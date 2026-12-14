<?php

declare(strict_types=1);

namespace App\Modules\Cash\Policies;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;

/**
 * R-ROL-02 et R-CAI-05. L'appartenance à l'entreprise est déjà garantie par
 * le scope global (une caisse d'une autre entreprise n'est jamais chargée).
 */
final readonly class CashRegisterPolicy
{
    public function __construct(private CurrentCompany $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->can(Permission::RegistersView);
    }

    public function view(User $user, CashRegister $register): bool
    {
        return $this->current->can(Permission::RegistersViewAll)
            || ($this->current->can(Permission::RegistersView) && $register->isAssignedTo($user));
    }

    public function create(User $user): bool
    {
        return $this->current->can(Permission::RegistersManage);
    }

    public function update(User $user, CashRegister $register): bool
    {
        return $this->current->can(Permission::RegistersManage);
    }

    public function openSession(User $user, CashRegister $register): bool
    {
        return $this->canOperate($user, $register);
    }

    public function canOperate(User $user, CashRegister $register): bool
    {
        if ($this->current->can(Permission::SessionsOperateAll)) {
            return true;
        }

        return $this->current->can(Permission::SessionsOperate) && $register->isAssignedTo($user);
    }
}
