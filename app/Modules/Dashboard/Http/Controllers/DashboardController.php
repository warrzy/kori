<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SC-01-17 : indicateurs limités au périmètre visible de l'utilisateur (R-ROL-02, R-CAI-05).
 */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentCompany $current): Response
    {
        /** @var User $user */
        $user = $request->user();
        $company = $current->getOrFail();
        $seesAll = $current->can(Permission::RegistersViewAll);

        $registers = CashRegister::query();
        $sessions = CashSession::query();
        if (! $seesAll) {
            $registers->assignedTo($user);
            $sessions->whereHas('register', fn (Builder $q) => $q->whereHas('cashiers', fn (Builder $c) => $c->whereKey($user->id)));
        }

        $tz = $company->timezone;
        $monthStart = now($tz)->startOfMonth()->utc();

        $monthDifferences = (clone $sessions)
            ->whereIn('status', [CashSessionStatus::Closed->value, CashSessionStatus::Validated->value])
            ->where('closed_at', '>=', $monthStart)
            ->where('closing_difference', '!=', 0);

        return Inertia::render('Dashboard', [
            'stats' => [
                'active_registers' => (clone $registers)->active()->count(),
                'open_sessions' => (clone $sessions)->where('status', CashSessionStatus::Open->value)->count(),
                'to_validate' => (clone $sessions)->where('status', CashSessionStatus::Closed->value)->count(),
                'month_differences_count' => (clone $monthDifferences)->count(),
                'month_differences_total' => Money::of((int) (clone $monthDifferences)->sum('closing_difference'), $company->currency),
            ],
            'recentSessions' => (clone $sessions)
                ->with(['register', 'opener', 'closer'])
                ->orderByDesc('opened_at')
                ->limit(8)
                ->get()
                ->map(fn (CashSession $s) => CashPresenter::session($s))
                ->all(),
            'hasRegisters' => CashRegister::query()->exists(),
        ]);
    }
}
