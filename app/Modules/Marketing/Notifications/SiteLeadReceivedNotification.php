<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Notifications;

use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Messaging\Notifications\KoriNotification;

final class SiteLeadReceivedNotification extends KoriNotification
{
    public function __construct(private readonly SiteLead $lead) {}

    public function type(): string
    {
        return 'marketing.lead_received';
    }

    protected function subject(): string
    {
        return 'Nouvelle demande — '.$this->lead->type->label();
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => $this->lead->type->label(),
            'intro' => [
                'Une nouvelle demande a été reçue depuis le site KORI CAISSE.',
            ],
            'rows' => [
                'Nom' => $this->lead->name,
                'E-mail' => $this->lead->email,
                'Téléphone' => $this->lead->phone ?? '—',
                'Entreprise' => $this->lead->company_name ?? '—',
                'Message' => $this->lead->message ? mb_substr($this->lead->message, 0, 200) : '—',
            ],
            'tone' => 'info',
        ];
    }

    protected function dedupBase(): string
    {
        return 'lead:'.$this->lead->uuid;
    }
}
