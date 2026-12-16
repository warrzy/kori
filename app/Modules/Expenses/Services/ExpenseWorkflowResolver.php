<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Services;

use App\Modules\Core\Authorization\Permission;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseWorkflowSetting;
use App\Modules\Tenancy\Models\Membership;

/**
 * Règles de seuils et niveaux d'approbation (R-WF-01, R-WF-02).
 */
final readonly class ExpenseWorkflowResolver
{
    public function __construct(private ExpenseWorkflowSetting $settings) {}

    public static function forCompanyId(int $companyId): self
    {
        $settings = ExpenseWorkflowSetting::query()->where('company_id', $companyId)->first();
        if ($settings === null) {
            $settings = new ExpenseWorkflowSetting([
                'company_id' => $companyId,
                'tier_one_threshold' => 10_000,
                'tier_two_threshold' => 100_000,
                'prevent_self_approval' => true,
                'require_justificatif' => true,
            ]);
        }

        return new self($settings);
    }

    /**
     * Nombre total d'approbations requises (1 ou 2).
     */
    public function requiredApprovalCount(int $amount): int
    {
        return $amount >= $this->settings->tier_two_threshold ? 2 : 1;
    }

    /**
     * La première approbation exige un valideur « senior » (admin / propriétaire).
     */
    public function firstApprovalRequiresSenior(int $amount): bool
    {
        return $amount >= $this->settings->tier_one_threshold
            && $amount < $this->settings->tier_two_threshold;
    }

    public function settings(): ExpenseWorkflowSetting
    {
        return $this->settings;
    }

    public function blocksSelfApproval(ExpenseRequest $request): bool
    {
        if (! $this->settings->prevent_self_approval) {
            return false;
        }

        return ! self::isSingleMemberCompany($request->company_id);
    }

    public function userCanApproveStep(ExpenseRequest $request, Membership $membership): bool
    {
        if (! $membership->role->can(Permission::ExpensesApprove)) {
            return false;
        }

        $needsSenior = match ($request->status->value) {
            'submitted' => $this->firstApprovalRequiresSenior($request->amount),
            'pending_second_approval' => true,
            default => false,
        };

        if ($needsSenior && ! $membership->role->can(Permission::ExpensesApproveSenior)) {
            return false;
        }

        if ($request->status->value === 'pending_second_approval'
            && $request->first_approved_by === $membership->user_id
            && $this->requiredApprovalCount($request->amount) > 1) {
            // R-WF-02 — séparation : le même validateur ne peut pas faire les deux niveaux.
            return false;
        }

        return true;
    }

    public static function isSingleMemberCompany(int $companyId): bool
    {
        return Membership::query()->where('company_id', $companyId)->where('is_active', true)->count() === 1;
    }
}
