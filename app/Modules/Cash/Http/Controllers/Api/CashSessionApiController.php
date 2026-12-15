<?php

declare(strict_types=1);

namespace App\Modules\Cash\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Actions\CloseCashSession;
use App\Modules\Cash\Actions\OpenCashSession;
use App\Modules\Cash\Actions\ValidateCashSession;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Http\Requests\CashCountRequest;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Core\Http\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CashSessionApiController extends Controller
{
    private const array RELATIONS = ['register', 'opener', 'closer', 'validator'];

    public function index(Request $request, CashQueries $queries): JsonResponse
    {
        Gate::authorize('viewAny', CashSession::class);
        /** @var array{status?: string|null, register?: string|null, from?: string|null, to?: string|null, per_page?: int|null} $filters */
        $filters = $request->validate([...CashQueries::sessionFilterRules(), 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::paginated(
            $queries->sessions($user, $filters)->with(self::RELATIONS)->paginate(ApiResponse::perPage($filters['per_page'] ?? null))->withQueryString(),
            fn (CashSession $s) => CashPresenter::session($s),
        );
    }

    public function show(CashSession $session, CashBalanceCalculator $calculator): JsonResponse
    {
        $session->load(self::RELATIONS);
        Gate::authorize('view', $session);

        return ApiResponse::item(CashPresenter::session($session), meta: [
            'expected' => $session->isOpen() ? $calculator->expected($session) : null,
            'denominations' => $session->currency->denominations(),
            'can' => ['close' => Gate::allows('close', $session), 'validate' => Gate::allows('validate', $session)],
        ]);
    }

    /** POST /cash-registers/{register}/sessions — ouverture (Idempotency-Key + client_reference, R-SES-10). */
    public function open(CashCountRequest $request, CashRegister $register, OpenCashSession $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $session = $action->handle($register, $user, $request->countData());

        return ApiResponse::item(CashPresenter::session($session->load(self::RELATIONS)), $session->wasRecentlyCreated ? 201 : 200);
    }

    public function close(CashCountRequest $request, CashSession $session, CloseCashSession $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item(CashPresenter::session($action->handle($session, $user, $request->countData())->load(self::RELATIONS)));
    }

    public function validateSession(Request $request, CashSession $session, ValidateCashSession $action): JsonResponse
    {
        $session->load('register');
        Gate::authorize('validate', $session);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']], [], ['note' => 'commentaire'])['note'] ?? null;
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item(CashPresenter::session($action->handle($session, $user, is_string($note) ? $note : null)->load(self::RELATIONS)));
    }
}
