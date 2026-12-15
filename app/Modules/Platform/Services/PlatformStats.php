<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Models\User;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Tenancy\Models\Company;

/**
 * Statistiques de la plateforme (R-PLA-02, R-PLA-04) : uniquement des compteurs réels,
 * jamais de montants, d'écarts ni de contenu des sessions des clients.
 */
final class PlatformStats
{
    /**
     * @return array<string, int>
     */
    public function counters(): array
    {
        $sessions = CashSession::query()->withoutGlobalScopes();

        return [
            'companies' => Company::query()->count(),
            'companies_active' => Company::query()->where('status', Company::STATUS_ACTIVE)->count(),
            'companies_suspended' => Company::query()->where('status', Company::STATUS_SUSPENDED)->count(),
            'users' => User::query()->count(),
            'registers' => CashRegister::query()->withoutGlobalScopes()->count(),
            'open_sessions' => (clone $sessions)->where('status', CashSessionStatus::Open->value)->count(),
            'signups_7d' => Company::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'signups_30d' => Company::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'subscriptions_trialing' => Subscription::query()->withoutGlobalScopes()->where('status', SubscriptionStatus::Trialing->value)->count(),
            'subscriptions_active' => Subscription::query()->withoutGlobalScopes()->where('status', SubscriptionStatus::Active->value)->count(),
            'terminals' => PosTerminal::query()->withoutGlobalScopes()->count(),
            'terminals_active' => PosTerminal::query()->withoutGlobalScopes()->where('status', PosTerminal::STATUS_ACTIVE)->count(),
            // Site commercial — compteurs CMS / leads (données réelles, R-PLA-04).
            'site_pages_published' => SitePage::query()->where('status', PageStatus::Published)->count(),
            'leads_new' => SiteLead::query()->where('status', LeadStatus::New)->count(),
            'leads_contact_new' => SiteLead::query()->where('type', LeadType::Contact)->where('status', LeadStatus::New)->count(),
            'leads_demo_new' => SiteLead::query()->where('type', LeadType::Demo)->where('status', LeadStatus::New)->count(),
            'subscription_intents_submitted' => SubscriptionIntent::query()->where('status', 'submitted')->count(),
        ];
    }

    /**
     * Inscriptions des 30 derniers jours, par jour (graphique).
     *
     * @return list<array{date: string, count: int}>
     */
    public function signupsByDay(): array
    {
        $rows = Company::query()->where('created_at', '>=', now()->subDays(29)->startOfDay())->get(['created_at'])
            ->groupBy(fn (Company $c) => $c->created_at->format('Y-m-d'))->map->count();

        $days = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = now()->subDays($i)->format('Y-m-d');
            $days[] = ['date' => $d, 'count' => (int) ($rows[$d] ?? 0)];
        }

        return $days;
    }
}
