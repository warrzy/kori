<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CashMovements\Actions\SaveMovementCategory;
use App\Modules\CashMovements\Enums\CategoryDirection;
use App\Modules\CashMovements\Http\Presenters\MovementPresenter;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\MovementCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class MovementCategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage', CashMovement::class);

        return Inertia::render('CashMovements/Categories/Index', [
            'categories' => MovementCategory::query()->orderBy('code')->get()
                ->map(fn (MovementCategory $c) => MovementPresenter::category($c))
                ->all(),
            'directions' => CategoryDirection::options(),
        ]);
    }

    public function store(Request $request, SaveMovementCategory $action): RedirectResponse
    {
        Gate::authorize('manage', CashMovement::class);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'direction' => ['required', Rule::enum(CategoryDirection::class)],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'code.required' => 'Le code est obligatoire.',
            'name.required' => 'Le libellé est obligatoire.',
        ]);

        $action->handle($data);

        return back()->with('success', 'Catégorie enregistrée.');
    }

    public function update(Request $request, MovementCategory $category, SaveMovementCategory $action): RedirectResponse
    {
        Gate::authorize('manage', CashMovement::class);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'direction' => ['required', Rule::enum(CategoryDirection::class)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $action->handle($data, $category);

        return back()->with('success', 'Catégorie mise à jour.');
    }
}
