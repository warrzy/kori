<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Notifications;

use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Messaging\Notifications\KoriNotification;

final class SubscriptionIntentSubmittedNotification extends KoriNotification
{
    public function __construct(private readonly SubscriptionIntent $intent) {}

    public function type(): string
    {
        return 'marketing.subscription_intent';
    }

    protected function subject(): string
    {
        return 'Demande de souscription — '.($this->intent->company_name ?? $this->intent->email ?? 'sans nom');
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Parcours de souscription finalisé',
            'intro' => [
                'Une demande de souscription a été enregistrée (aucun paiement en ligne).',
            ],
            'rows' => [
                'Entreprise' => $this->intent->company_name ?? '—',
                'E-mail' => $this->intent->email ?? '—',
                'Offre' => $this->intent->plan_code ?? '—',
                'Période' => $this->intent->billing_cycle === 'yearly' ? 'Annuelle' : ($this->intent->billing_cycle === 'monthly' ? 'Mensuelle' : '—'),
                'Référence' => $this->intent->uuid,
            ],
            'tone' => 'info',
        ];
    }

    protected function dedupBase(): string
    {
        return 'subscription-intent:'.$this->intent->uuid;
    }
}
