<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\CashMovements\Actions\RecordCashMovement;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class ExecuteExpenseDisbursement
{
    public function __construct(
        private AuditLogger $audit,
        private RecordExpenseRequestEvent $events,
        private RecordCashMovement $recordMovement,
    ) {}

    public function handle(ExpenseRequest $request, CashRegister $register, User $user): ExpenseRequest
    {
        if (! $request->status->canExecute()) {
            throw BusinessRuleViolation::of('R-WF-04', 'status', 'Seule une demande approuvée peut être décaissée.');
        }

        if ($register->company_id !== $request->company_id) {
            throw BusinessRuleViolation::of('R-ENT-02', 'register', 'Caisse introuvable.');
        }

        return DB::transaction(function () use ($request, $register, $user): ExpenseRequest {
            /** @var ExpenseRequest $locked */
            $locked = ExpenseRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->cash_movement_id !== null) {
                return $locked;
            }

            $movement = $this->recordMovement->handle($register, $user, [
                'type' => MovementType::Outflow->value,
                'payment_method' => PaymentMethod::Cash->value,
                'amount' => $locked->amount,
                'label' => sprintf('Dépense %s — %s', $locked->reference, $locked->label),
                'note' => $locked->description,
                'client_reference' => (string) Str::uuid7(),
            ]);

            $locked->fill([
                'status' => ExpenseRequestStatus::Executed,
                'cash_register_id' => $register->id,
                'cash_movement_id' => $movement->id,
                'executed_by' => $user->id,
                'executed_at' => now(),
            ])->save();

            $this->events->handle($locked, ExpenseRequestEventType::Executed, $user, null, [
                'movement_uuid' => $movement->uuid,
            ]);
            $this->audit->log('expense_request.executed', $locked, [
                'movement' => $movement->uuid,
            ]);

            return $locked->fresh(['documents', 'events', 'movement', 'register']);
        });
    }
}
