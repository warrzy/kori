<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CashMovements\Actions\SaveParty;
use App\Modules\CashMovements\Enums\PartyType;
use App\Modules\CashMovements\Http\Presenters\MovementPresenter;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\Party;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class PartyController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage', CashMovement::class);

        return Inertia::render('CashMovements/Parties/Index', [
            'parties' => Party::query()->orderBy('name')->get()
                ->map(fn (Party $p) => MovementPresenter::party($p))
                ->all(),
            'types' => PartyType::options(),
        ]);
    }

    public function store(Request $request, SaveParty $action): RedirectResponse
    {
        Gate::authorize('manage', CashMovement::class);
        $data = $request->validate([
            'type' => ['required', Rule::enum(PartyType::class)],
            'name' => ['required', 'string', 'max:160'],
            'reference' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Le nom du tiers est obligatoire.',
        ]);

        $action->handle($data);

        return back()->with('success', 'Tiers enregistré.');
    }

    public function update(Request $request, Party $party, SaveParty $action): RedirectResponse
    {
        Gate::authorize('manage', CashMovement::class);
        $data = $request->validate([
            'type' => ['required', Rule::enum(PartyType::class)],
            'name' => ['required', 'string', 'max:160'],
            'reference' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $action->handle($data, $party);

        return back()->with('success', 'Tiers mis à jour.');
    }
}
