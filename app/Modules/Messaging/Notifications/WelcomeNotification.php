<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class WelcomeNotification extends KoriNotification
{
    public function __construct(public readonly int $companyIdValue, public readonly string $companyName) {}

    public function type(): string
    {
        return 'account.welcome';
    }

    protected function subject(): string
    {
        return 'Bienvenue sur KORI CAISSE';
    }

    public function companyId(): int
    {
        return $this->companyIdValue;
    }

    protected function dedupBase(): string
    {
        return 'welcome';
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Bienvenue sur KORI CAISSE',
            'intro' => [
                'Votre entreprise « '.$this->companyName.' » est créée et vous en êtes le propriétaire.',
                'Première étape : créez votre caisse et affectez vos caissiers.',
            ],
            'action' => ['label' => 'Accéder à mon tableau de bord', 'url' => route('dashboard')],
            'outro' => ['Votre période d\'essai démarre aujourd\'hui.'],
        ];
    }
}
