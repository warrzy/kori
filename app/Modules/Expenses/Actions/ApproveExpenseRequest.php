<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Services\ExpenseWorkflowResolver;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Facades\DB;

final readonly class ApproveExpenseRequest
{
    public function __construct(
        private AuditLogger $audit,
        private RecordExpenseRequestEvent $events,
    ) {}

    public function handle(ExpenseRequest $request, User $user, ?string $comment = null): ExpenseRequest
    {
        if (! $request->status->canApprove()) {
            throw BusinessRuleViolation::of('R-WF-04', 'status', 'Cette demande n\'est pas en attente de validation.');
        }

        $membership = Membership::query()
            ->where('company_id', $request->company_id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->firstOrFail();

        $resolver = ExpenseWorkflowResolver::forCompanyId($request->company_id);

        if ($resolver->blocksSelfApproval($request) && $request->requested_by === $user->id) {
            throw BusinessRuleViolation::of('R-WF-03', 'approver', 'Vous ne pouvez pas approuver votre propre demande.');
        }

        if (! $resolver->userCanApproveStep($request, $membership)) {
            throw BusinessRuleViolation::of('R-WF-02', 'approver', 'Vous n\'êtes pas habilité à valider cette étape.');
        }

        return DB::transaction(function () use ($request, $user, $comment, $resolver): ExpenseRequest {
            /** @var ExpenseRequest $locked */
            $locked = ExpenseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            $required = $resolver->requiredApprovalCount($locked->amount);
            $comment = SaveExpenseRequestDraft::normalizeText($comment);

            if ($locked->status === ExpenseRequestStatus::Submitted) {
                $locked->first_approved_by = $user->id;
                $locked->first_approved_at = now();
                if ($required > 1) {
                    $locked->status = ExpenseRequestStatus::PendingSecondApproval;
                } else {
                    $locked->status = ExpenseRequestStatus::Approved;
                }
            } elseif ($locked->status === ExpenseRequestStatus::PendingSecondApproval) {
                $locked->second_approved_by = $user->id;
                $locked->second_approved_at = now();
                $locked->status = ExpenseRequestStatus::Approved;
            }

            $locked->save();

            $this->events->handle($locked, ExpenseRequestEventType::Approved, $user, $comment, [
                'status' => $locked->status->value,
            ]);
            $this->audit->log('expense_request.approved', $locked, [
                'status' => $locked->status->value,
            ]);

            return $locked->fresh(['documents', 'events']);
        });
    }
}
