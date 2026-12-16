<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Expenses\Actions\ApproveExpenseRequest;
use App\Modules\Expenses\Actions\ExecuteExpenseDisbursement;
use App\Modules\Expenses\Actions\RejectExpenseRequest;
use App\Modules\Expenses\Actions\SaveExpenseRequestDraft;
use App\Modules\Expenses\Actions\SubmitExpenseRequest;
use App\Modules\Expenses\Http\Presenters\ExpenseRequestPresenter;
use App\Modules\Expenses\Http\Requests\ExecuteExpenseRequestRequest;
use App\Modules\Expenses\Http\Requests\StoreExpenseRequestRequest;
use App\Modules\Expenses\Models\Document;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseWorkflowSetting;
use App\Modules\Expenses\Policies\ExpenseRequestPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExpenseRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ExpenseRequest::class);

        $requests = ExpenseRequest::query()
            ->with('requester')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ExpenseRequest $r) => ExpenseRequestPresenter::summary($r));

        return Inertia::render('Expenses/Requests/Index', [
            'requests' => $requests,
            'abilities' => $this->abilities(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', ExpenseRequest::class);

        return Inertia::render('Expenses/Requests/Form', [
            'expense' => null,
            'workflow' => $this->workflowSummary(),
        ]);
    }

    public function store(StoreExpenseRequestRequest $request, SaveExpenseRequestDraft $action): RedirectResponse
    {
        Gate::authorize('create', ExpenseRequest::class);

        $expense = $action->create($request->user(), [
            'amount' => (int) $request->validated('amount'),
            'label' => (string) $request->validated('label'),
            'description' => $request->validated('description'),
            'attachment' => $request->file('attachment'),
        ]);

        return redirect()->route('expenses.requests.show', $expense)
            ->with('success', 'Demande enregistrée en brouillon.');
    }

    public function show(ExpenseRequest $expenseRequest): Response
    {
        Gate::authorize('view', $expenseRequest);

        $expenseRequest->load(['requester', 'documents', 'events.user', 'movement', 'register']);

        return Inertia::render('Expenses/Requests/Show', [
            'expense' => ExpenseRequestPresenter::detail($expenseRequest),
            'workflow' => $this->workflowSummary(),
            'registers' => $this->registersWithOpenSession(),
            'abilities' => [
                ...$this->abilities(),
                'update' => Gate::allows('update', $expenseRequest),
                'submit' => Gate::allows('submit', $expenseRequest),
                'approve' => Gate::allows('approve', $expenseRequest),
                'reject' => Gate::allows('reject', $expenseRequest),
                'execute' => Gate::allows('execute', $expenseRequest),
            ],
        ]);
    }

    public function update(StoreExpenseRequestRequest $request, ExpenseRequest $expenseRequest, SaveExpenseRequestDraft $action): RedirectResponse
    {
        Gate::authorize('update', $expenseRequest);

        $action->update($expenseRequest, $request->user(), [
            'amount' => (int) $request->validated('amount'),
            'label' => (string) $request->validated('label'),
            'description' => $request->validated('description'),
            'attachment' => $request->file('attachment'),
        ]);

        return redirect()->route('expenses.requests.show', $expenseRequest)
            ->with('success', 'Brouillon mis à jour.');
    }

    public function submit(Request $request, ExpenseRequest $expenseRequest, SubmitExpenseRequest $action): RedirectResponse
    {
        Gate::authorize('submit', $expenseRequest);

        $action->handle($expenseRequest, $request->user());

        return redirect()->route('expenses.requests.show', $expenseRequest)
            ->with('success', 'Demande soumise pour validation.');
    }

    public function approve(Request $request, ExpenseRequest $expenseRequest, ApproveExpenseRequest $action): RedirectResponse
    {
        Gate::authorize('approve', $expenseRequest);

        $action->handle($expenseRequest, $request->user(), $request->string('comment')->toString() ?: null);

        return redirect()->route('expenses.requests.show', $expenseRequest)
            ->with('success', 'Demande validée.');
    }

    public function reject(Request $request, ExpenseRequest $expenseRequest, RejectExpenseRequest $action): RedirectResponse
    {
        Gate::authorize('reject', $expenseRequest);

        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:2000']], [
            'reason.required' => 'Le motif du refus est obligatoire.',
            'reason.min' => 'Le motif doit comporter au moins 5 caractères.',
        ]);

        $action->handle($expenseRequest, $request->user(), $request->string('reason')->toString());

        return redirect()->route('expenses.requests.show', $expenseRequest)
            ->with('success', 'Demande refusée.');
    }

    public function execute(ExecuteExpenseRequestRequest $request, ExpenseRequest $expenseRequest, ExecuteExpenseDisbursement $action): RedirectResponse
    {
        Gate::authorize('execute', $expenseRequest);

        $register = CashRegister::query()->where('uuid', $request->validated('register_uuid'))->firstOrFail();
        $action->handle($expenseRequest, $register, $request->user());

        return redirect()->route('expenses.requests.show', $expenseRequest)
            ->with('success', 'Décaissement enregistré.');
    }

    public function downloadDocument(ExpenseRequest $expenseRequest, Document $document): StreamedResponse
    {
        Gate::authorize('view', $expenseRequest);
        abort_unless($document->documentable_type === ExpenseRequest::class && $document->documentable_id === $expenseRequest->id, 404);

        abort_unless($document->verifyIntegrity(), 409, 'Intégrité du justificatif compromise.');

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    /**
     * @return array<string, bool>
     */
    private function abilities(): array
    {
        $policy = app(ExpenseRequestPolicy::class);
        $user = auth()->user();
        abort_if($user === null, 403);

        return [
            'create' => $policy->create($user),
        ];
    }

    /**
     * @return array<string, int|bool>
     */
    private function workflowSummary(): array
    {
        $company = app(CurrentCompany::class)->getOrFail();
        $settings = ExpenseWorkflowSetting::forCompany($company);

        return [
            'tier_one_threshold' => $settings->tier_one_threshold,
            'tier_two_threshold' => $settings->tier_two_threshold,
            'prevent_self_approval' => $settings->prevent_self_approval,
            'require_justificatif' => $settings->require_justificatif,
        ];
    }

    /**
     * @return list<array{uuid: string, code: string, name: string}>
     */
    private function registersWithOpenSession(): array
    {
        return CashRegister::query()
            ->where('is_active', true)
            ->whereHas('sessions', fn ($q) => $q->where('status', CashSessionStatus::Open))
            ->orderBy('code')
            ->get(['uuid', 'code', 'name'])
            ->map(fn (CashRegister $r) => ['uuid' => $r->uuid, 'code' => $r->code, 'name' => $r->name])
            ->values()
            ->all();
    }
}
