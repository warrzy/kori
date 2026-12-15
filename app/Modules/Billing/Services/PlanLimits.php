<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\PlanFeature;
use App\Modules\Billing\Enums\PlanLimit;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Core\Contracts\PlanGuard;
use App\Modules\Core\Contracts\UsageCounter;
use App\Modules\Core\Exceptions\PlanLimitReached;
use App\Modules\Tenancy\Models\Company;

/**
 * Offre effective d'une entreprise et contrôle de ses limites (R-ABO-03, R-ABO-04).
 */
final class PlanLimits implements PlanGuard
{
    public function currentSubscription(Company $company): ?Subscription
    {
        /** @var Subscription|null */
        return Subscription::query()->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->current()
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function effectivePlan(Company $company): ?Plan
    {
        $subscription = $this->currentSubscription($company);

        return $subscription !== null ? $subscription->plan : self::defaultPlan();
    }

    public static function defaultPlan(): ?Plan
    {
        $code = PlatformSettingsReader::get('billing.default_plan', config('kori.billing.default_plan'));

        /** @var Plan|null */
        return Plan::query()->where('code', $code)->first();
    }

    public function usage(Company $company, PlanLimit $limit): int
    {
        /** @var iterable<UsageCounter> $counters */
        $counters = app()->tagged(BillingServiceProvider::USAGE_COUNTERS_TAG);
        foreach ($counters as $counter) {
            if ($counter->limit() === $limit->value) {
                return $counter->count($company);
            }
        }

        return 0;
    }

    /**
     * @return array<string, array{label: string, used: int, max: int|null}>
     */
    public function usageSummary(Company $company): array
    {
        $plan = $this->effectivePlan($company);
        $summary = [];
        foreach ([PlanLimit::Users, PlanLimit::Registers, PlanLimit::Terminals] as $limit) {
            $summary[$limit->value] = ['label' => $limit->label(), 'used' => $this->usage($company, $limit), 'max' => $plan?->limit($limit)];
        }

        return $summary;
    }

    public function assertCanAdd(Company $company, string $limit, string $field): void
    {
        $limitEnum = PlanLimit::from($limit);
        $max = $this->effectivePlan($company)?->limit($limitEnum);
        if ($max === null) {
            return;
        }

        if ($this->usage($company, $limitEnum) + 1 > $max) {
            throw PlanLimitReached::for(
                $limit,
                $field,
                sprintf('Limite de votre offre atteinte : %d %s au maximum. Contactez KORI pour changer d\'offre.', $max, mb_strtolower($limitEnum->label())),
            );
        }
    }

    public function allows(Company $company, string $feature): bool
    {
        return $this->effectivePlan($company)?->hasFeature(PlanFeature::from($feature)) ?? false;
    }
}
