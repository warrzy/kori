<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Models\User;

/**
 * Le jeton n'apparaît que dans le lien de l'e-mail : jamais dans l'historique (R-MSG-01).
 */
final class ResetPasswordNotification extends KoriNotification
{
    public function __construct(#[\SensitiveParameter] public readonly string $token) {}

    public function type(): string
    {
        return 'account.password_reset';
    }

    protected function subject(): string
    {
        return 'Réinitialisation de votre mot de passe KORI CAISSE';
    }

    protected function content(object $notifiable): array
    {
        /** @var User $notifiable */
        $expire = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return [
            'title' => 'Réinitialisation du mot de passe',
            'intro' => ['Vous recevez cet e-mail car une réinitialisation du mot de passe a été demandée pour votre compte.'],
            'action' => ['label' => 'Choisir un nouveau mot de passe', 'url' => route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()])],
            'outro' => ['Ce lien expire dans '.$expire.' minutes.', 'Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.'],
        ];
    }
}
