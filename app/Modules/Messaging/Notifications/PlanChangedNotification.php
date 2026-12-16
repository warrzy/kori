<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Tenancy\Models\Company;

/** Changement d'offre (client + alerte admin selon toggles). */
final class PlanChangedNotification extends KoriNotification
{
    public function __construct(
        private readonly Company $company,
        private readonly Plan $plan,
        private readonly BillingCycle $cycle,
        private readonly Subscription $subscription,
        private readonly bool $forAdmin = false,
    ) {}

    public function type(): string
    {
        return $this->forAdmin ? 'billing.plan_changed' : 'billing.plan_changed_customer';
    }

    public function companyId(): ?int
    {
        return $this->forAdmin ? null : $this->company->id;
    }

    protected function subject(): string
    {
        return $this->forAdmin
            ? 'Changement d\'offre — '.$this->company->name
            : 'Votre offre KORI CAISSE a été mise à jour';
    }

    protected function content(object $notifiable): array
    {
        $period = $this->cycle === BillingCycle::Yearly ? 'Annuelle' : 'Mensuelle';

        return [
            'title' => $this->forAdmin ? 'Offre modifiée' : 'Nouvelle offre active',
            'intro' => [
                $this->forAdmin
                    ? 'Le Super Admin a attribué une offre à une entreprise.'
                    : 'Votre abonnement a été mis à jour par l\'équipe KORI CAISSE.',
            ],
            'rows' => [
                'Entreprise' => $this->company->name,
                'Offre' => $this->plan->name.' ('.$this->plan->code.')',
                'Période' => $period,
            ],
            'tone' => 'info',
        ];
    }

    protected function dedupBase(): string
    {
        // Une attribution = un abonnement : les réattributions du même plan restent notifiables.
        return 'plan-changed:'.$this->subscription->id.':'.($this->forAdmin ? 'a' : 'c');
    }
}
