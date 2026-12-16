<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Policies;

use App\Models\User;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Services\ExpenseWorkflowResolver;
use App\Modules\Tenancy\Models\Membership;

final readonly class ExpenseRequestPolicy
{
    public function __construct(private CurrentCompany $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->can(Permission::ExpensesView);
    }

    public function view(User $user, ExpenseRequest $request): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->current->can(Permission::ExpensesSubmit);
    }

    public function update(User $user, ExpenseRequest $request): bool
    {
        return $this->current->can(Permission::ExpensesSubmit)
            && $request->requested_by === $user->id
            && $request->status->canEdit();
    }

    public function submit(User $user, ExpenseRequest $request): bool
    {
        return $this->update($user, $request);
    }

    public function approve(User $user, ExpenseRequest $request): bool
    {
        if (! $this->current->can(Permission::ExpensesApprove) || ! $request->status->canApprove()) {
            return false;
        }

        $membership = Membership::query()
            ->where('company_id', $request->company_id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if ($membership === null) {
            return false;
        }

        return ExpenseWorkflowResolver::forCompanyId($request->company_id)->userCanApproveStep($request, $membership);
    }

    public function reject(User $user, ExpenseRequest $request): bool
    {
        return $this->current->can(Permission::ExpensesApprove)
            && $request->status->canReject()
            && $request->requested_by !== $user->id;
    }

    public function execute(User $user, ExpenseRequest $request): bool
    {
        return $this->current->can(Permission::ExpensesExecute)
            && $request->status->canExecute();
    }
}
