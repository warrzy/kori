<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

final class VerifyEmailNotification extends KoriNotification
{
    public function type(): string
    {
        return 'account.verify_email';
    }

    protected function subject(): string
    {
        return 'Confirmez votre adresse e-mail KORI CAISSE';
    }

    protected function content(object $notifiable): array
    {
        /** @var User $notifiable */
        $url = URL::temporarySignedRoute('verification.verify', Carbon::now()->addMinutes(60), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ]);

        return [
            'title' => 'Confirmez votre adresse e-mail',
            'intro' => ['Cliquez sur le bouton ci-dessous pour confirmer l\'adresse de votre compte KORI CAISSE.'],
            'action' => ['label' => 'Confirmer mon adresse', 'url' => $url],
            'outro' => ['Ce lien expire dans 60 minutes.'],
        ];
    }
}
