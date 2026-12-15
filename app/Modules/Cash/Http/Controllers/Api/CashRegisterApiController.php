<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Actions\SaveCashRegister;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Http\Requests\CashRegisterRequest;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CashRegisterApiController extends Controller
{
    public function index(Request $request, CashQueries $queries): JsonResponse
    {
        Gate::authorize('viewAny', CashRegister::class);
        $filters = $request->validate(['active' => ['nullable', 'boolean'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        /** @var User $user */
        $user = $request->user();

        $query = $queries->registers($user)->with(['openSession.opener', 'cashiers']);
        if (array_key_exists('active', $filters) && $filters['active'] !== null) {
            $query->where('is_active', (bool) $filters['active']);
        }

        return ApiResponse::paginated(
            $query->paginate(ApiResponse::perPage($filters['per_page'] ?? null))->withQueryString(),
            fn (CashRegister $r) => CashPresenter::register($r),
        );
    }

    public function store(CashRegisterRequest $request, SaveCashRegister $action): JsonResponse
    {
        /** @var array{code: string, name: string, description?: string|null, account_code?: string|null, cashier_ids?: list<int>} $data */
        $data = $request->validated();
        $register = $action->create($data)->load(['openSession.opener', 'cashiers']);

        return ApiResponse::item(CashPresenter::register($register), 201);
    }

    public function show(CashRegister $register): JsonResponse
    {
        Gate::authorize('view', $register);

        return ApiResponse::item(CashPresenter::register($register->load(['openSession.opener', 'cashiers'])));
    }

    public function update(CashRegisterRequest $request, CashRegister $register, SaveCashRegister $action): JsonResponse
    {
        /** @var array{code: string, name: string, description?: string|null, account_code?: string|null, cashier_ids?: list<int>} $data */
        $data = $request->validated();

        return ApiResponse::item(CashPresenter::register($action->update($register, $data)->load(['openSession.opener', 'cashiers'])));
    }

    public function status(Request $request, CashRegister $register, SaveCashRegister $action): JsonResponse
    {
        Gate::authorize('update', $register);
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];

        return ApiResponse::item(CashPresenter::register($action->setActive($register, $active)->load(['openSession.opener', 'cashiers'])));
    }
}
