<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Expenses\Enums\ExpenseRequestEventType;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Services\DocumentStorage;
use App\Modules\Expenses\Services\ExpenseReferenceGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final readonly class SaveExpenseRequestDraft
{
    public function __construct(
        private AuditLogger $audit,
        private ExpenseReferenceGenerator $references,
        private DocumentStorage $documents,
        private RecordExpenseRequestEvent $events,
        private CurrentCompany $company,
    ) {}

    /**
     * @param  array{amount: int, label: string, description?: string|null, attachment?: UploadedFile|null}  $data
     */
    public function create(User $user, array $data): ExpenseRequest
    {
        $this->assertAmount((int) $data['amount']);

        return DB::transaction(function () use ($user, $data): ExpenseRequest {
            $company = $this->company->getOrFail();
            $request = new ExpenseRequest([
                'reference' => $this->references->next($company->id),
                'status' => ExpenseRequestStatus::Draft,
                'amount' => (int) $data['amount'],
                'currency' => $company->currency,
                'label' => mb_substr(trim($data['label']), 0, 200),
                'description' => self::normalizeText($data['description'] ?? null),
                'requested_by' => $user->id,
            ]);
            $request->save();

            $attachment = $data['attachment'] ?? null;
            if ($attachment instanceof UploadedFile) {
                $this->documents->store($request, $attachment, $user);
                $this->events->handle($request, ExpenseRequestEventType::DocumentAdded, $user);
            }

            $this->events->handle($request, ExpenseRequestEventType::Created, $user);
            $this->audit->log('expense_request.created', $request, [
                'reference' => $request->reference,
                'amount' => $request->amount,
            ]);

            return $request;
        });
    }

    /**
     * @param  array{amount?: int, label?: string, description?: string|null, attachment?: UploadedFile|null}  $data
     */
    public function update(ExpenseRequest $request, User $user, array $data): ExpenseRequest
    {
        if (! $request->status->canEdit()) {
            throw BusinessRuleViolation::of('R-WF-04', 'status', 'Cette demande n\'est plus modifiable.');
        }

        return DB::transaction(function () use ($request, $user, $data): ExpenseRequest {
            if (isset($data['amount'])) {
                $this->assertAmount((int) $data['amount']);
                $request->amount = (int) $data['amount'];
            }
            if (isset($data['label'])) {
                $label = trim((string) $data['label']);
                if ($label === '') {
                    throw BusinessRuleViolation::of('R-WF-05', 'label', 'Le libellé est obligatoire.');
                }
                $request->label = mb_substr($label, 0, 200);
            }
            if (array_key_exists('description', $data)) {
                $request->description = self::normalizeText($data['description']);
            }
            $request->save();

            $attachment = $data['attachment'] ?? null;
            if ($attachment instanceof UploadedFile) {
                $this->documents->store($request, $attachment, $user);
                $this->events->handle($request, ExpenseRequestEventType::DocumentAdded, $user);
            }

            return $request->fresh(['documents', 'events']);
        });
    }

    private function assertAmount(int $amount): void
    {
        if ($amount <= 0) {
            throw BusinessRuleViolation::of('R-GEN-03', 'amount', 'Le montant doit être strictement positif.');
        }
        if ($amount > Money::MAX_AMOUNT) {
            throw BusinessRuleViolation::of('R-GEN-03', 'amount', 'Le montant dépasse la limite autorisée.');
        }
    }

    public static function normalizeText(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }
}
