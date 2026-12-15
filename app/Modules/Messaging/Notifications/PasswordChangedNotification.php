<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class PasswordChangedNotification extends KoriNotification
{
    public function __construct() {}

    public function type(): string
    {
        return 'account.password_changed';
    }

    protected function subject(): string
    {
        return 'Votre mot de passe KORI CAISSE a été modifié';
    }

    public function companyId(): ?int
    {
        return null;
    }

    protected function dedupBase(): ?string
    {
        return null;
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Mot de passe modifié',
            'intro' => ['Le mot de passe de votre compte KORI CAISSE vient d\'être modifié le '.now()->format('d/m/Y à H:i').' (UTC).'],
            'outro' => ['Si vous n\'êtes pas à l\'origine de ce changement, réinitialisez immédiatement votre mot de passe et prévenez votre administrateur.'],
            'action' => ['label' => 'Réinitialiser mon mot de passe', 'url' => route('password.request')],
            'tone' => 'warning',
        ];
    }
}
