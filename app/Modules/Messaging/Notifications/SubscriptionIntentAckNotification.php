<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Marketing\Models\SubscriptionIntent;

/** Accusé de réception au prospect après soumission du parcours (R-MSG-08). */
final class SubscriptionIntentAckNotification extends KoriNotification
{
    public function __construct(private readonly SubscriptionIntent $intent) {}

    public function type(): string
    {
        return 'marketing.subscription_ack';
    }

    protected function subject(): string
    {
        return 'Nous avons bien reçu votre demande — KORI CAISSE';
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Demande enregistrée',
            'intro' => [
                'Merci. Votre demande de souscription a bien été reçue.',
                'Aucun paiement n\'a été effectué. Notre équipe vous recontacte pour la suite.',
            ],
            'rows' => [
                'Entreprise' => $this->intent->company_name ?? '—',
                'Offre' => $this->intent->plan_code ?? '—',
                'Référence' => $this->intent->uuid,
            ],
            'tone' => 'success',
        ];
    }

    protected function dedupBase(): string
    {
        return 'subscription-ack:'.$this->intent->uuid;
    }
}
