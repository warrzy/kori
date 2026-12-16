<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

use App\Modules\Messaging\Services\MailSettings;

final class SmtpTestNotification extends KoriNotification
{
    public function __construct() {}

    public function type(): string
    {
        return 'platform.smtp_test';
    }

    protected function subject(): string
    {
        return 'Test d\'envoi KORI CAISSE';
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
            'title' => 'Test d\'envoi réussi',
            'intro' => ['Cet e-mail confirme que la messagerie transactionnelle de KORI CAISSE fonctionne.', 'Mode : '.(app(MailSettings::class)->isEffectivelySandbox() ? 'bac à sable' : 'production').'.'],
        ];
    }
}
