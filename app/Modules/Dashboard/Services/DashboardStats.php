<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Models\User;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Http\Presenters\CashPresenter;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Queries\CashQueries;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Support\Money;
use App\Modules\Core\Tenancy\CurrentCompany;

/**
 * Indicateurs du tableau de bord, adaptés au rôle (web et API). Uniquement des données réelles.
 */
final readonly class DashboardStats
{
    public function __construct(
        private CurrentCompany $current,
        private CashQueries $queries,
        private PlanLimits $plans,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $company = $this->current->getOrFail();
        $role = $this->current->role() ?? Role::Cashier;

        $sessions = $this->queries->sessions($user);
        $monthStart = now($company->timezone)->startOfMonth()->utc();
        $monthDifferences = (clone $sessions)
            ->whereIn('status', [CashSessionStatus::Closed->value, CashSessionStatus::Validated->value])
            ->where('closed_at', '>=', $monthStart)
            ->where('closing_difference', '!=', 0);

        $data = [
            'role' => $role->value,
            'stats' => [
                'active_registers' => $this->queries->registers($user)->active()->count(),
                'open_sessions' => (clone $sessions)->where('status', CashSessionStatus::Open->value)->count(),
                'to_validate' => (clone $sessions)->where('status', CashSessionStatus::Closed->value)->count(),
                'month_differences_count' => (clone $monthDifferences)->count(),
                'month_differences_total' => Money::of((int) (clone $monthDifferences)->sum('closing_difference'), $company->currency),
            ],
            'recentSessions' => (clone $sessions)->with(['register', 'opener', 'closer'])->limit(8)->get()
                ->map(fn (CashSession $s) => CashPresenter::session($s))->all(),
            'hasRegisters' => CashRegister::query()->exists(),
        ];

        // Caissier : sa caisse, sa session en cours.
        if ($role === Role::Cashier) {
            $data['myRegisters'] = $this->queries->registers($user)->active()->with('openSession.opener')->get()
                ->map(fn (CashRegister $r) => CashPresenter::register($r))->all();
            $mine = (clone $sessions)->where('status', CashSessionStatus::Open->value)->where('opened_by', $user->id)->with('register')->first();
            $data['mySession'] = $mine !== null ? CashPresenter::session($mine) : null;
        }

        // Gestionnaire, propriétaire, administrateur, comptable : supervision.
        if ($this->current->can(Permission::RegistersViewAll)) {
            $data['openSessions'] = (clone $sessions)->where('status', CashSessionStatus::Open->value)->with(['register', 'opener'])->limit(10)->get()
                ->map(fn (CashSession $s) => CashPresenter::session($s))->all();
            $data['pendingValidations'] = (clone $sessions)->where('status', CashSessionStatus::Closed->value)->with(['register', 'opener', 'closer'])->limit(10)->get()
                ->map(fn (CashSession $s) => CashPresenter::session($s))->all();
            $data['recentDifferences'] = (clone $monthDifferences)->with(['register', 'opener', 'closer'])->limit(5)->get()
                ->map(fn (CashSession $s) => CashPresenter::session($s))->all();
        }

        // Propriétaire / administrateur : abonnement et utilisation de l'offre.
        if ($this->current->can(Permission::CompanyManage)) {
            $subscription = $this->plans->currentSubscription($company);
            $data['subscription'] = $subscription?->toPresentation();
            $data['usage'] = $this->plans->usageSummary($company);
            $data['members'] = $company->memberships()->where('is_active', true)->count();
        }

        return $data;
    }
}
