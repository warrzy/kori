<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseWorkflowSetting;
use App\Modules\Expenses\Services\ExpenseWorkflowResolver;
use Illuminate\Support\Facades\DB;

final readonly class SubmitExpenseRequest
{
    public function __construct(
        private AuditLogger $audit,
        private RecordExpenseRequestEvent $events,
        private CurrentCompany $company,
    ) {}

    public function handle(ExpenseRequest $request, User $user): ExpenseRequest
    {
        if (! $request->status->canSubmit()) {
            throw BusinessRuleViolation::of('R-WF-04', 'status', 'Seul un brouillon peut être soumis.');
        }

        if ($request->requested_by !== $user->id) {
            throw BusinessRuleViolation::of('R-WF-06', 'request', 'Seul le demandeur peut soumettre cette demande.');
        }

        $company = $this->company->getOrFail();
        $settings = ExpenseWorkflowSetting::forCompany($company);
        if ($settings->require_justificatif && $request->documents()->count() === 0) {
            throw BusinessRuleViolation::of('R-GED-03', 'attachment', 'Un justificatif est obligatoire avant la soumission.');
        }

        return DB::transaction(function () use ($request, $user): ExpenseRequest {
            $request->fill([
                'status' => ExpenseRequestStatus::Submitted,
                'submitted_at' => now(),
            ])->save();

            $this->events->handle($request, ExpenseRequestEventType::Submitted, $user);
            $resolver = ExpenseWorkflowResolver::forCompanyId($request->company_id);
            $this->audit->log('expense_request.submitted', $request, [
                'required_approvals' => $resolver->requiredApprovalCount($request->amount),
            ]);

            return $request->fresh(['documents', 'events']);
        });
    }
}
