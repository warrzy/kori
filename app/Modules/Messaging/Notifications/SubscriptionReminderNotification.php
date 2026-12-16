<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Marketing\Models\SubscriptionIntent;

/** Relance commerciale sur une intention soumise non traitée (R-MSG-08). */
final class SubscriptionReminderNotification extends KoriNotification
{
    public function __construct(private readonly SubscriptionIntent $intent) {}

    public function type(): string
    {
        return 'marketing.subscription_reminder';
    }

    protected function subject(): string
    {
        return 'Rappel — demande de souscription en attente';
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Relance souscription',
            'intro' => [
                'Une demande de souscription est toujours en attente de traitement.',
            ],
            'rows' => [
                'Entreprise' => $this->intent->company_name ?? '—',
                'E-mail' => $this->intent->email ?? '—',
                'Offre' => $this->intent->plan_code ?? '—',
                'Statut' => $this->intent->status,
                'Référence' => $this->intent->uuid,
            ],
            'tone' => 'warning',
        ];
    }

    protected function dedupBase(): string
    {
        return 'subscription-reminder:'.$this->intent->uuid.':'.now()->format('Y-m-d');
    }
}
