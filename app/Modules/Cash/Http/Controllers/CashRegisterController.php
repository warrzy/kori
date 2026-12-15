<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Cash\Actions\SaveCashRegister;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Http\Requests\CashRegisterRequest;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class CashRegisterController extends Controller
{
    public function __construct(private readonly CurrentCompany $current) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CashRegister::class);
        $user = $this->user($request);

        // R-CAI-05 : un caissier ne voit que ses caisses (requête partagée avec l'API).
        $query = app(CashQueries::class)->registers($user)->with(['openSession.opener', 'cashiers']);

        return Inertia::render('Cash/Registers/Index', [
            'registers' => $query->get()->map(fn (CashRegister $r) => CashPresenter::register($r))->all(),
            'can' => [
                'create' => Gate::allows('create', CashRegister::class),
            ],
            'usage' => $this->current->can(Permission::CompanyManage) || $this->current->can(Permission::RegistersManage)
                ? app(PlanLimits::class)->usageSummary($this->current->getOrFail())['registers']
                : null,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', CashRegister::class);

        return Inertia::render('Cash/Registers/Form', [
            'register' => null,
            'members' => $this->members(),
            'defaultAccount' => CashRegister::DEFAULT_ACCOUNT,
        ]);
    }

    public function store(CashRegisterRequest $request, SaveCashRegister $action): RedirectResponse
    {
        Gate::authorize('create', CashRegister::class);

        /** @var array{code: string, name: string, description?: string|null, account_code?: string|null, cashier_ids?: list<int>} $data */
        $data = $request->validated();
        $register = $action->create($data);

        return to_route('cash.registers.show', $register)->with('success', 'La caisse '.$register->code.' a été créée.');
    }

    public function show(Request $request, CashRegister $register): Response
    {
        Gate::authorize('view', $register);
        $register->load(['openSession.opener', 'cashiers']);

        $sessions = $register->sessions()
            ->with(['register', 'opener', 'closer', 'validator'])
            ->orderByDesc('sequence')
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($s) => CashPresenter::session($s));

        $user = $this->user($request);

        return Inertia::render('Cash/Registers/Show', [
            'register' => CashPresenter::register($register),
            'sessions' => $sessions,
            'can' => [
                'update' => Gate::allows('update', $register),
                'open' => $register->is_active && $register->openSession === null && Gate::allows('openSession', $register),
                'close' => $register->openSession !== null && Gate::forUser($user)->allows('close', $register->openSession),
            ],
        ]);
    }

    public function edit(CashRegister $register): Response
    {
        Gate::authorize('update', $register);
        $register->load('cashiers');

        return Inertia::render('Cash/Registers/Form', [
            'register' => CashPresenter::register($register),
            'members' => $this->members(),
            'defaultAccount' => CashRegister::DEFAULT_ACCOUNT,
        ]);
    }

    public function update(CashRegisterRequest $request, CashRegister $register, SaveCashRegister $action): RedirectResponse
    {
        Gate::authorize('update', $register);

        /** @var array{code: string, name: string, description?: string|null, account_code?: string|null, cashier_ids?: list<int>} $data */
        $data = $request->validated();
        $action->update($register, $data);

        return to_route('cash.registers.show', $register)->with('success', 'La caisse a été mise à jour.');
    }

    public function toggle(Request $request, CashRegister $register, SaveCashRegister $action): RedirectResponse
    {
        Gate::authorize('update', $register);
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        $action->setActive($register, (bool) $active);

        return back()->with('success', $active ? 'La caisse est activée.' : 'La caisse est désactivée.');
    }

    /**
     * Membres actifs affectables (R-CAI-05).
     *
     * @return list<array{id: int, name: string, email: string, role: string, role_label: string}>
     */
    private function members(): array
    {
        return $this->current->getOrFail()->memberships()
            ->where('is_active', true)
            ->with('user')
            ->get()
            ->sortBy(fn ($m) => $m->user->name)
            ->map(fn ($m) => [
                'id' => $m->user->id,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
            ])
            ->values()
            ->all();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
