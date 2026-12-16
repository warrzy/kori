<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\CashMovements\Actions\TransferCashBetweenRegisters;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Policies\CashMovementPolicy;
use App\Modules\Core\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class CashTransferController extends Controller
{
    public function __construct(private readonly CashQueries $cashQueries) {}

    public function create(Request $request): Response
    {
        Gate::authorize('create', CashMovement::class);
        $user = $this->user($request);
        $registers = $this->cashQueries->registers($user)->with('openSession')->active()->get();

        return Inertia::render('CashMovements/Transfers/Form', [
            'registers' => $registers->map(fn (CashRegister $r) => [
                'uuid' => $r->uuid,
                'code' => $r->code,
                'name' => $r->name,
                'currency' => $r->currency->value,
                'has_open_session' => $r->openSession !== null,
            ])->all(),
        ]);
    }

    public function store(Request $request, TransferCashBetweenRegisters $action): RedirectResponse
    {
        Gate::authorize('create', CashMovement::class);
        $data = $request->validate([
            'from_register_uuid' => ['required', 'uuid'],
            'to_register_uuid' => ['required', 'uuid', 'different:from_register_uuid'],
            'amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'to_register_uuid.different' => 'Choisissez une caisse de destination différente.',
            'amount.required' => 'Le montant est obligatoire.',
        ]);

        $from = CashRegister::query()->where('uuid', $data['from_register_uuid'])->firstOrFail();
        $to = CashRegister::query()->where('uuid', $data['to_register_uuid'])->firstOrFail();
        $policy = app(CashMovementPolicy::class);
        $user = $this->user($request);
        abort_unless($policy->operateOn($user, $from) && $policy->operateOn($user, $to), 403);

        $transfer = $action->handle($from, $to, $user, $data);

        return to_route('cash.movements.index')
            ->with('success', 'Transfert de '.$transfer->money()->format().' enregistré.');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
