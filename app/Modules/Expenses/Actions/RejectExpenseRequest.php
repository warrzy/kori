<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use Illuminate\Support\Facades\DB;

final readonly class RejectExpenseRequest
{
    public function __construct(
        private AuditLogger $audit,
        private RecordExpenseRequestEvent $events,
    ) {}

    public function handle(ExpenseRequest $request, User $user, string $reason): ExpenseRequest
    {
        if (! $request->status->canReject()) {
            throw BusinessRuleViolation::of('R-WF-04', 'status', 'Cette demande ne peut plus être refusée.');
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw BusinessRuleViolation::of('R-WF-07', 'reason', 'Le motif du refus doit comporter au moins 5 caractères.');
        }

        if ($request->requested_by === $user->id) {
            throw BusinessRuleViolation::of('R-WF-03', 'approver', 'Vous ne pouvez pas refuser votre propre demande.');
        }

        return DB::transaction(function () use ($request, $user, $reason): ExpenseRequest {
            $request->fill([
                'status' => ExpenseRequestStatus::Rejected,
                'rejected_by' => $user->id,
                'rejected_at' => now(),
                'rejection_reason' => mb_substr($reason, 0, 2000),
            ])->save();

            $this->events->handle($request, ExpenseRequestEventType::Rejected, $user, $reason);
            $this->audit->log('expense_request.rejected', $request, []);

            return $request->fresh(['documents', 'events']);
        });
    }
}
