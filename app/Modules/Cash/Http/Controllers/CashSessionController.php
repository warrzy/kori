<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Actions\CloseCashSession;
use App\Modules\Cash\Actions\OpenCashSession;
use App\Modules\Cash\Actions\ValidateCashSession;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Http\Requests\CashCountRequest;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class CashSessionController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CashSession::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:open,closed,validated'],
            'register' => ['nullable', 'uuid'],
        ]);

        $query = CashSession::query()
            ->with(['register', 'opener', 'closer', 'validator'])
            ->orderByDesc('opened_at')
            ->orderByDesc('id');

        if (! $this->current->can(Permission::RegistersViewAll)) {
            $user = $this->user($request);
            $query->whereHas('register', fn (Builder $q) => $q->whereHas('cashiers', fn (Builder $c) => $c->whereKey($user->id)));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['register'])) {
            $query->whereHas('register', fn (Builder $q) => $q->where('uuid', $filters['register']));
        }

        $registers = CashRegister::query()->orderBy('code')->get(['uuid', 'code', 'name']);
        if (! $this->current->can(Permission::RegistersViewAll)) {
            $registers = CashRegister::query()->assignedTo($this->user($request))->orderBy('code')->get(['uuid', 'code', 'name']);
        }

        return Inertia::render('Cash/Sessions/Index', [
            'sessions' => $query->paginate(20)->withQueryString()->through(fn (CashSession $s) => CashPresenter::session($s)),
            'filters' => [
                'status' => $filters['status'] ?? null,
                'register' => $filters['register'] ?? null,
            ],
            'statuses' => CashSessionStatus::options(),
            'registers' => $registers->map(fn (CashRegister $r) => ['uuid' => $r->uuid, 'code' => $r->code, 'name' => $r->name])->all(),
        ]);
    }

    public function create(CashRegister $register): Response|RedirectResponse
    {
        Gate::authorize('openSession', $register);
        $register->load('openSession');

        if ($register->openSession !== null) {
            return to_route('cash.sessions.show', $register->openSession)->with('warning', 'Une session est déjà ouverte sur cette caisse.');
        }

        /** @var CashSession|null $previous */
        $previous = $register->sessions()->orderByDesc('sequence')->first();

        return Inertia::render('Cash/Sessions/Open', [
            'register' => CashPresenter::register($register),
            'denominations' => $register->currency->denominations(),
            'referenceAmount' => $previous?->money($previous->closing_counted_amount),
        ]);
    }

    public function store(CashCountRequest $request, CashRegister $register, OpenCashSession $action): RedirectResponse
    {
        Gate::authorize('openSession', $register);

        $session = $action->handle($register, $this->user($request), $request->countData());

        return to_route('cash.sessions.show', $session)->with('success', 'La session '.$session->reference().' est ouverte.');
    }

    public function show(Request $request, CashSession $session, CashBalanceCalculator $calculator): Response
    {
        $session->load(['register', 'opener', 'closer', 'validator']);
        Gate::authorize('view', $session);

        return Inertia::render('Cash/Sessions/Show', [
            'session' => CashPresenter::session($session),
            'expected' => $session->isOpen() ? $calculator->expected($session) : null,
            'can' => [
                'close' => Gate::allows('close', $session),
                'validate' => Gate::allows('validate', $session),
            ],
        ]);
    }

    public function closeForm(CashSession $session, CashBalanceCalculator $calculator): Response|RedirectResponse
    {
        $session->load(['register', 'opener']);
        Gate::authorize('view', $session);

        if (! $session->isOpen()) {
            return to_route('cash.sessions.show', $session)->with('warning', 'Cette session est déjà clôturée.');
        }
        Gate::authorize('close', $session);

        return Inertia::render('Cash/Sessions/Close', [
            'session' => CashPresenter::session($session),
            'denominations' => $session->currency->denominations(),
            'expected' => $calculator->expected($session),
            'breakdown' => array_map(
                fn (array $line): array => ['key' => $line['key'], 'label' => $line['label'], 'amount' => $line['amount']],
                $calculator->breakdown($session),
            ),
        ]);
    }

    public function close(CashCountRequest $request, CashSession $session, CloseCashSession $action): RedirectResponse
    {
        $session->load('register');
        Gate::authorize('close', $session);

        $closed = $action->handle($session, $this->user($request), $request->countData());
        $difference = Money::of((int) $closed->closing_difference, $closed->currency);

        return to_route('cash.sessions.show', $closed)->with(
            $difference->isZero() ? 'success' : 'warning',
            $difference->isZero() ? 'Session clôturée sans écart.' : 'Session clôturée avec un écart de '.$difference->format().'.',
        );
    }

    public function validateSession(Request $request, CashSession $session, ValidateCashSession $action): RedirectResponse
    {
        $session->load('register');
        Gate::authorize('validate', $session);

        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']], [], ['note' => 'commentaire'])['note'] ?? null;
        $action->handle($session, $this->user($request), is_string($note) ? $note : null);

        return to_route('cash.sessions.show', $session)->with('success', 'La session est validée et verrouillée.');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
