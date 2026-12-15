<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Policies;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Policies\CashRegisterPolicy;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;

final readonly class CashMovementPolicy
{
    public function __construct(
        private CurrentCompany $current,
        private CashRegisterPolicy $registers,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->current->can(Permission::MovementsView);
    }

    public function view(User $user, CashMovement $movement): bool
    {
        return $this->viewAny($user) && $this->registers->view($user, $movement->register);
    }

    public function create(User $user): bool
    {
        return $this->current->can(Permission::MovementsOperate);
    }

    public function operateOn(User $user, CashRegister $register): bool
    {
        if (! $this->current->can(Permission::MovementsOperate)) {
            return false;
        }

        if ($this->current->can(Permission::MovementsOperateAll)) {
            return true;
        }

        return $this->registers->canOperate($user, $register);
    }

    public function reverse(User $user, CashMovement $movement): bool
    {
        if (! $movement->isPosted() || $movement->reverses_id !== null) {
            return false;
        }

        if ($this->current->can(Permission::MovementsReverse)) {
            return $this->registers->view($user, $movement->register);
        }

        // Caissier : contre-passation sur ses caisses affectées uniquement.
        return $this->operateOn($user, $movement->register);
    }

    public function manage(User $user): bool
    {
        return $this->current->can(Permission::MovementsManage);
    }
}
