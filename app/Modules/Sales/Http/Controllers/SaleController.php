<?php

declare(strict_types=1);

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Sales\Actions\FinalizeSale;
use App\Modules\Sales\Actions\SaveSaleDraft;
use App\Modules\Sales\Http\Presenters\SalePresenter;
use App\Modules\Sales\Http\Requests\FinalizeSaleRequest;
use App\Modules\Sales\Http\Requests\StoreSaleRequest;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Policies\SalePolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SaleController extends Controller
{
    public function __construct(
        private SalePresenter $presenter,
        private CurrentCompany $currentCompany,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Sale::class);

        $sales = Sale::query()
            ->with('creator')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Sale $sale) => $this->presenter->summary($sale));

        return Inertia::render('Sales/Invoices/Index', [
            'sales' => $sales,
            'abilities' => $this->abilities(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Sale::class);

        return Inertia::render('Sales/Invoices/Form', [
            'sale' => null,
            'registers' => $this->registersWithOpenSession(),
        ]);
    }

    public function store(StoreSaleRequest $request, SaveSaleDraft $action): RedirectResponse
    {
        Gate::authorize('create', Sale::class);

        $sale = $action->handle(null, $request->user(), $request->validated());

        return redirect()->route('sales.invoices.show', $sale)
            ->with('success', 'Vente enregistrée en brouillon.');
    }

    public function show(Sale $sale): Response
    {
        Gate::authorize('view', $sale);

        $sale->load(['lines', 'creator', 'movement', 'register']);

        return Inertia::render('Sales/Invoices/Show', [
            'sale' => $this->presenter->detail($sale),
            'registers' => $this->registersWithOpenSession(),
            'abilities' => [
                'update' => Gate::allows('update', $sale),
                'finalize' => Gate::allows('finalize', $sale),
            ],
        ]);
    }

    public function edit(Sale $sale): Response
    {
        Gate::authorize('update', $sale);

        $sale->load('lines');

        return Inertia::render('Sales/Invoices/Form', [
            'sale' => $this->presenter->detail($sale),
            'registers' => $this->registersWithOpenSession(),
        ]);
    }

    public function update(StoreSaleRequest $request, Sale $sale, SaveSaleDraft $action): RedirectResponse
    {
        Gate::authorize('update', $sale);

        $action->handle($sale, $request->user(), $request->validated());

        return redirect()->route('sales.invoices.show', $sale)
            ->with('success', 'Brouillon mis à jour.');
    }

    public function finalize(FinalizeSaleRequest $request, Sale $sale, FinalizeSale $action): RedirectResponse
    {
        Gate::authorize('finalize', $sale);

        $action->handle($sale, $request->user(), $request->validated());

        return redirect()->route('sales.invoices.show', $sale)
            ->with('success', 'Vente finalisée.');
    }

    /**
     * @return array{create: bool}
     */
    private function abilities(): array
    {
        $policy = app(SalePolicy::class);
        $user = auth()->user();
        abort_if($user === null, 403);

        return [
            'create' => $policy->create($user),
        ];
    }

    /**
     * @return list<array{uuid: string, code: string, name: string}>
     */
    private function registersWithOpenSession(): array
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $query = CashRegister::query()
            ->where('is_active', true)
            ->whereHas('sessions', fn ($q) => $q->where('status', CashSessionStatus::Open));

        if (
            ! $this->currentCompany->can(Permission::MovementsOperateAll)
            && ! $this->currentCompany->can(Permission::RegistersViewAll)
        ) {
            $query->assignedTo($user);
        }

        return $query
            ->orderBy('code')
            ->get(['uuid', 'code', 'name'])
            ->map(fn (CashRegister $r) => [
                'uuid' => $r->uuid,
                'code' => $r->code,
                'name' => $r->name,
            ])
            ->all();
    }
}
