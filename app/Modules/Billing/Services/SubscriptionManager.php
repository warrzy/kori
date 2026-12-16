<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionSuspended;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPayment;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\Currency;
use App\Modules\Messaging\Notifications\PaymentProofNotification;
use App\Modules\Messaging\Notifications\PlanChangedNotification;
use App\Modules\Messaging\Services\AdminMailNotifier;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Cycle de vie des abonnements (R-ABO-01 à R-ABO-06). Aucun prestataire de paiement (R-ABO-07).
 */
final class SubscriptionManager
{
    public function startTrial(Company $company, ?Plan $plan = null): ?Subscription
    {
        $plan ??= PlanLimits::defaultPlan();
        if ($plan === null) {
            return null;
        }

        return DB::transaction(function () use ($company, $plan): Subscription {
            $this->closeCurrent($company, SubscriptionStatus::Cancelled);

            $trial = $plan->trial_days > 0;
            $subscription = new Subscription([
                'plan_id' => $plan->id,
                'status' => $trial ? SubscriptionStatus::Trialing : SubscriptionStatus::Active,
                'billing_cycle' => BillingCycle::Monthly,
                'trial_ends_at' => $trial ? now()->addDays($plan->trial_days) : null,
                'current_period_starts_at' => now(),
                'current_period_ends_at' => $trial ? now()->addDays($plan->trial_days) : now()->addMonth(),
            ]);
            $subscription->setAttribute('company_id', $company->id);
            $subscription->save();

            return $subscription;
        });
    }

    /**
     * Attribution ou changement d'offre par le Super Admin : nouvelle période active.
     */
    public function assign(Company $company, Plan $plan, BillingCycle $cycle): Subscription
    {
        $subscription = DB::transaction(function () use ($company, $plan, $cycle): Subscription {
            $this->closeCurrent($company, SubscriptionStatus::Cancelled);

            $subscription = new Subscription([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_cycle' => $cycle,
                'current_period_starts_at' => now(),
                'current_period_ends_at' => now()->addMonths($cycle->months()),
            ]);
            $subscription->setAttribute('company_id', $company->id);
            $subscription->save();

            if ($company->isSuspended()) {
                $this->reactivateCompany($company);
            }

            return $subscription;
        });

        // R-MSG-08 — client + admin (toggles) ; dédup liée à l'abonnement créé.
        $owners = Membership::query()->where('company_id', $company->id)
            ->where('is_active', true)->where('role', Role::Owner->value)->with('user')->get();
        foreach ($owners as $m) {
            $m->user->notify(new PlanChangedNotification($company, $plan, $cycle, $subscription, false));
        }
        app(AdminMailNotifier::class)->notify(new PlanChangedNotification($company, $plan, $cycle, $subscription, true));

        return $subscription;
    }

    /**
     * Enregistre un justificatif de paiement manuel (hors PSP — R-ABO-07).
     *
     * @param  array{amount: int, currency?: string, provider?: string, provider_reference?: string}  $data
     */
    public function recordPaymentProof(Company $company, array $data): SubscriptionPayment
    {
        $current = $this->current($company);
        if ($current === null) {
            throw new \InvalidArgumentException('Aucun abonnement actif pour enregistrer un paiement.');
        }

        $currencyCode = is_string($data['currency'] ?? null) ? (string) $data['currency'] : $company->currency->value;
        $currency = Currency::tryFrom($currencyCode);
        if ($currency === null) {
            throw new \InvalidArgumentException('Devise invalide : '.$currencyCode.'.');
        }

        $payment = new SubscriptionPayment([
            'subscription_id' => $current->id,
            'amount' => (int) $data['amount'],
            'currency' => $currency,
            'status' => 'succeeded',
            'provider' => (string) ($data['provider'] ?? 'manual'),
            'provider_reference' => isset($data['provider_reference']) ? (string) $data['provider_reference'] : null,
            'paid_at' => now(),
        ]);
        $payment->setAttribute('company_id', $company->id);
        $payment->save();

        $owners = Membership::query()->where('company_id', $company->id)
            ->where('is_active', true)->where('role', Role::Owner->value)->with('user')->get();
        foreach ($owners as $m) {
            $m->user->notify(new PaymentProofNotification($company, $payment, false));
        }
        app(AdminMailNotifier::class)->notify(new PaymentProofNotification($company, $payment, true));

        return $payment;
    }

    public function suspend(Company $company, string $reason): void
    {
        DB::transaction(function () use ($company, $reason): void {
            $current = $this->current($company);
            if ($current !== null && $current->status !== SubscriptionStatus::Suspended) {
                $current->forceFill(['status' => SubscriptionStatus::Suspended, 'suspended_at' => now()])->save();
            }
            $company->forceFill(['status' => Company::STATUS_SUSPENDED, 'suspended_at' => now(), 'suspension_reason' => $reason])->save();
        });

        SubscriptionSuspended::dispatch($company, $reason);
    }

    public function reactivate(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            $current = $this->current($company);
            if ($current !== null && $current->status === SubscriptionStatus::Suspended) {
                $current->forceFill([
                    'status' => SubscriptionStatus::Active,
                    'suspended_at' => null,
                    'current_period_starts_at' => now(),
                    'current_period_ends_at' => now()->addMonths($current->billing_cycle->months()),
                ])->save();
            }
            $this->reactivateCompany($company);
        });
    }

    /**
     * Traitement quotidien (R-ABO-06) : fins d'essai et de période, délai de grâce.
     *
     * @return array{expired: int, past_due: int, suspended: int}
     */
    public function process(?Carbon $now = null): array
    {
        $now ??= now();
        $result = ['expired' => 0, 'past_due' => 0, 'suspended' => 0];
        $graceDays = (int) PlatformSettingsReader::get('billing.grace_days', config('kori.billing.grace_days'));

        $query = fn () => Subscription::query()->withoutGlobalScopes();

        foreach ($query()->where('status', SubscriptionStatus::Trialing->value)->where('trial_ends_at', '<=', $now)->get() as $s) {
            $s->forceFill(['status' => SubscriptionStatus::Expired, 'expired_at' => $now])->save();
            $result['expired']++;
        }

        foreach ($query()->where('status', SubscriptionStatus::Active->value)->where('current_period_ends_at', '<=', $now)->get() as $s) {
            $status = $s->auto_renew ? SubscriptionStatus::PastDue : SubscriptionStatus::Expired;
            $s->forceFill(['status' => $status, 'expired_at' => $status === SubscriptionStatus::Expired ? $now : null])->save();
            $result[$status === SubscriptionStatus::PastDue ? 'past_due' : 'expired']++;
        }

        $limit = $now->copy()->subDays($graceDays);
        $overdue = $query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', SubscriptionStatus::PastDue->value)->where('current_period_ends_at', '<=', $limit))
                ->orWhere(fn ($q) => $q->where('status', SubscriptionStatus::Expired->value)->where('expired_at', '<=', $limit)))
            ->get();

        foreach ($overdue as $s) {
            /** @var Company|null $company */
            $company = Company::query()->find($s->company_id);
            if ($company === null || $company->isSuspended()) {
                continue;
            }
            // Un abonnement expiré n'est plus « courant » : la suspension porte sur l'entreprise.
            if ($s->status === SubscriptionStatus::PastDue) {
                $s->forceFill(['status' => SubscriptionStatus::Suspended, 'suspended_at' => $now])->save();
            }
            $this->suspend($company, 'Abonnement expiré');
            $result['suspended']++;
        }

        return $result;
    }

    public function current(Company $company): ?Subscription
    {
        /** @var Subscription|null */
        return Subscription::query()->withoutGlobalScopes()->where('company_id', $company->id)->current()->latest('id')->first();
    }

    private function closeCurrent(Company $company, SubscriptionStatus $status): void
    {
        $current = $this->current($company);
        $current?->forceFill(['status' => $status, 'cancelled_at' => now()])->save();
    }

    private function reactivateCompany(Company $company): void
    {
        $company->forceFill(['status' => Company::STATUS_ACTIVE, 'suspended_at' => null, 'suspension_reason' => null])->save();
    }
}
