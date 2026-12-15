<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class SubscriptionSuspendedNotification extends KoriNotification
{
    public function __construct(public readonly int $companyIdValue, public readonly string $companyName, public readonly string $reason) {}

    public function type(): string
    {
        return 'billing.subscription_suspended';
    }

    protected function subject(): string
    {
        return 'Votre accès KORI CAISSE est suspendu';
    }

    public function companyId(): int
    {
        return $this->companyIdValue;
    }

    protected function dedupBase(): string
    {
        return 'suspended:'.now()->format('Y-m-d');
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Entreprise suspendue',
            'intro' => ['L\'accès à « '.$this->companyName.' » est suspendu.', 'Motif : '.$this->reason.'.'],
            'outro' => ['Vos données sont conservées. Contactez le support KORI CAISSE pour réactiver votre accès.'],
            'tone' => 'danger',
        ];
    }
}
