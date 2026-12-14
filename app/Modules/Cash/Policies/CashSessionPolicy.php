<?php

declare(strict_types=1);

namespace App\Modules\Cash\Policies;

use App\Models\User;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;

final readonly class CashSessionPolicy
{
    public function __construct(
        private CurrentCompany $current,
        private CashRegisterPolicy $registers,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->current->can(Permission::RegistersView);
    }

    public function view(User $user, CashSession $session): bool
    {
        return $this->registers->view($user, $session->register);
    }

    /**
     * R-SES-06 : l'ouvreur (toujours affecté ou habilité) ou un responsable.
     */
    public function close(User $user, CashSession $session): bool
    {
        if (! $session->isOpen()) {
            return false;
        }

        if ($this->current->can(Permission::SessionsOperateAll)) {
            return true;
        }

        return $session->opened_by === $user->id
            && $this->registers->canOperate($user, $session->register);
    }

    /**
     * R-SES-07 (la séparation des tâches est contrôlée dans l'action, avec un message explicite).
     */
    public function validate(User $user, CashSession $session): bool
    {
        return $session->isClosed() && $this->current->can(Permission::SessionsValidate);
    }
}
