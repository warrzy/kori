<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\CashMovements\Actions\RecordCashMovement;
use App\Modules\CashMovements\Actions\ReverseCashMovement;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Http\Presenters\MovementPresenter;
use App\Modules\CashMovements\Http\Requests\RecordMovementRequest;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\CashMovementAttachment;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use App\Modules\CashMovements\Policies\CashMovementPolicy;
use App\Modules\CashMovements\Queries\MovementQueries;
use App\Modules\CashMovements\Services\CashJournalExport;
use App\Modules\CashMovements\Services\CashSessionBalanceGuard;
use App\Modules\CashMovements\Services\MovementVoucherPdf;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Enums\PaperWidth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CashMovementController extends Controller
{
    public function __construct(
        private readonly CurrentCompany $current,
        private readonly MovementQueries $queries,
        private readonly CashQueries $cashQueries,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CashMovement::class);

        /** @var array{type?: string|null, payment_method?: string|null, status?: string|null, register?: string|null, from?: string|null, to?: string|null, q?: string|null} $filters */
        $filters = $request->validate(MovementQueries::filterRules());
        $user = $this->user($request);
        $registers = $this->cashQueries->registers($user)->get(['uuid', 'code', 'name']);

        return Inertia::render('CashMovements/Journal/Index', [
            'movements' => $this->queries->movements($user, $filters)
                ->paginate(25)
                ->withQueryString()
                ->through(fn (CashMovement $m) => MovementPresenter::movement($m)),
            'filters' => [
                'type' => $filters['type'] ?? null,
                'payment_method' => $filters['payment_method'] ?? null,
                'status' => $filters['status'] ?? null,
                'register' => $filters['register'] ?? null,
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'q' => $filters['q'] ?? null,
            ],
            'registers' => $registers->map(fn (CashRegister $r) => [
                'uuid' => $r->uuid,
                'code' => $r->code,
                'name' => $r->name,
            ])->all(),
            'types' => MovementType::options(),
            'methods' => PaymentMethod::options(),
            'can' => [
                'create' => Gate::allows('create', CashMovement::class),
                'export' => $this->current->can(Permission::ReportsExport),
                'manage' => Gate::allows('manage', CashMovement::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', CashMovement::class);
        $user = $this->user($request);
        $registers = $this->cashQueries->registers($user)->with('openSession')->active()->get();

        return Inertia::render('CashMovements/Movements/Form', [
            'registers' => $registers->map(fn (CashRegister $r) => [
                'uuid' => $r->uuid,
                'code' => $r->code,
                'name' => $r->name,
                'currency' => $r->currency->value,
                'has_open_session' => $r->openSession !== null,
                'open_session_uuid' => $r->openSession?->uuid,
            ])->all(),
            'categories' => MovementCategory::query()->where('is_active', true)->orderBy('name')->get()
                ->map(fn (MovementCategory $c) => MovementPresenter::category($c))->all(),
            'parties' => Party::query()->where('is_active', true)->orderBy('name')->get()
                ->map(fn (Party $p) => MovementPresenter::party($p))->all(),
            'types' => MovementType::options(),
            'methods' => PaymentMethod::options(),
            'defaults' => [
                'register' => $request->query('register'),
                'type' => $request->query('type', MovementType::Inflow->value),
            ],
        ]);
    }

    public function store(
        RecordMovementRequest $request,
        RecordCashMovement $action,
    ): RedirectResponse {
        Gate::authorize('create', CashMovement::class);

        $register = CashRegister::query()->where('uuid', $request->string('register_uuid'))->firstOrFail();
        abort_unless(app(CashMovementPolicy::class)->operateOn($this->user($request), $register), 403);

        $movement = $action->handle($register, $this->user($request), [
            ...$request->validated(),
            'attachment' => $request->file('attachment'),
        ]);

        return to_route('cash.movements.show', $movement)
            ->with('success', $movement->type->label().' '.$movement->number.' enregistré.');
    }

    public function show(
        CashMovement $movement,
        CashBalanceCalculator $calculator,
        CashSessionBalanceGuard $guard,
    ): Response {
        Gate::authorize('view', $movement);
        $movement->load(['register', 'session.register', 'category', 'party', 'recorder', 'attachments', 'reverses', 'reversedBy']);

        $expected = null;
        $alert = false;
        if ($movement->session !== null) {
            $expected = $calculator->expected($movement->session);
            $alert = $guard->alertTriggered($movement->session, $movement->register);
        }

        return Inertia::render('CashMovements/Movements/Show', [
            'movement' => MovementPresenter::movement($movement),
            'expectedBalance' => $expected,
            'cashAlert' => $alert,
            'can' => [
                'reverse' => Gate::allows('reverse', $movement),
                'reprint' => $this->current->can(Permission::TicketReprint),
            ],
        ]);
    }

    public function reverse(Request $request, CashMovement $movement, ReverseCashMovement $action): RedirectResponse
    {
        Gate::authorize('reverse', $movement);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $reversal = $action->handle($movement, $this->user($request), $data['note'] ?? null);

        return to_route('cash.movements.show', $reversal)
            ->with('success', 'Contre-passation '.$reversal->number.' enregistrée.');
    }

    public function voucher(
        Request $request,
        CashMovement $movement,
        MovementVoucherPdf $pdf,
    ): StreamedResponse {
        Gate::authorize('view', $movement);
        $width = (int) $request->integer('width', 80) === 58 ? PaperWidth::Mm58 : PaperWidth::Mm80;
        $duplicate = $request->boolean('duplicate');
        if ($duplicate) {
            abort_unless($this->current->can(Permission::TicketReprint), 403);
        }

        $company = $this->current->getOrFail();
        $binary = $pdf->render($movement, $company, $width, $duplicate);
        $filename = sprintf('bon-%s-%dmm.pdf', $movement->number, $width->value);

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    public function downloadAttachment(CashMovement $movement, CashMovementAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $movement);
        abort_unless($attachment->cash_movement_id === $movement->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($this->current->can(Permission::ReportsExport), 403);
        /** @var array{type?: string|null, payment_method?: string|null, status?: string|null, register?: string|null, from?: string|null, to?: string|null, q?: string|null} $filters */
        $filters = $request->validate(MovementQueries::filterRules());
        $query = $this->queries->movements($this->user($request), $filters);
        $company = $this->current->getOrFail();

        return response()->streamDownload(function () use ($query, $company): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, CashJournalExport::HEADERS, ';');
            $query->chunk(500, function ($movements) use ($out, $company): void {
                foreach ($movements as $movement) {
                    fputcsv($out, CashJournalExport::row($movement, $company->timezone), ';');
                }
            });
            fclose($out);
        }, 'kori-brouillard-'.now($company->timezone)->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function brouillard(
        Request $request,
        CashBalanceCalculator $calculator,
    ): Response {
        Gate::authorize('viewAny', CashMovement::class);
        $user = $this->user($request);
        $date = $request->validate(['date' => ['nullable', 'date']])['date']
            ?? now($this->current->getOrFail()->timezone)->toDateString();

        $currency = $this->current->getOrFail()->currency;

        // Totaux opérationnels : exclure originaux annulés et écritures de contre-passation.
        $movements = $this->queries->movements($user, [
            'from' => $date,
            'to' => $date,
            'effective' => true,
        ])->get();

        $inflows = $movements->where('type', MovementType::Inflow)->sum('amount');
        $outflows = $movements->where('type', MovementType::Outflow)->sum('amount');
        $byMethod = $movements->groupBy(fn (CashMovement $m) => $m->payment_method->value)
            ->map(fn ($group, $method) => [
                'method' => $method,
                'label' => PaymentMethod::from((string) $method)->label(),
                'inflow' => Money::of((int) $group->where('type', MovementType::Inflow)->sum('amount'), $currency),
                'outflow' => Money::of((int) $group->where('type', MovementType::Outflow)->sum('amount'), $currency),
            ])->values()->all();

        $registers = $this->cashQueries->registers($user)->with('openSession')->get();
        $balances = $registers->map(function (CashRegister $r) use ($calculator): array {
            $session = $r->openSession;
            $expected = $session !== null ? $calculator->expected($session) : null;

            return [
                'uuid' => $r->uuid,
                'code' => $r->code,
                'name' => $r->name,
                'expected' => $expected,
                'ceiling' => $r->cash_ceiling !== null ? Money::of($r->cash_ceiling, $r->currency) : null,
                'alert_threshold' => $r->cash_alert_threshold !== null
                    ? Money::of($r->cash_alert_threshold, $r->currency)
                    : null,
            ];
        })->all();

        return Inertia::render('CashMovements/Journal/Brouillard', [
            'date' => $date,
            'movements' => $movements->map(fn (CashMovement $m) => MovementPresenter::movement($m))->values()->all(),
            'totals' => [
                'inflow' => Money::of((int) $inflows, $currency),
                'outflow' => Money::of((int) $outflows, $currency),
                'net' => Money::of((int) $inflows - (int) $outflows, $currency),
            ],
            'byMethod' => $byMethod,
            'balances' => $balances,
            'can' => ['export' => $this->current->can(Permission::ReportsExport)],
        ]);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
