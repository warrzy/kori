<?php

declare(strict_types=1);

namespace App\Modules\Sales\Policies;

use App\Models\User;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;

final class SalePolicy
{
    public function __construct(private CurrentCompany $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->can(Permission::SalesView);
    }

    public function view(User $user, Sale $sale): bool
    {
        return $this->current->can(Permission::SalesView)
            && $sale->company_id === $this->current->id();
    }

    public function create(User $user): bool
    {
        return $this->current->can(Permission::SalesOperate);
    }

    public function update(User $user, Sale $sale): bool
    {
        return $this->current->can(Permission::SalesOperate)
            && $sale->company_id === $this->current->id()
            && $sale->status === SaleStatus::Draft;
    }

    public function finalize(User $user, Sale $sale): bool
    {
        return $this->current->can(Permission::SalesOperate)
            && $sale->company_id === $this->current->id()
            && $sale->status->canFinalize();
    }
}
