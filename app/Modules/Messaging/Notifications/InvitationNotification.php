<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class InvitationNotification extends KoriNotification
{
    public function __construct(public readonly int $companyIdValue, public readonly string $companyName, public readonly string $roleLabel, public readonly string $inviterName, public readonly string $invitationUuid, #[\SensitiveParameter] private readonly string $token) {}

    public function type(): string
    {
        return 'member.invitation';
    }

    protected function subject(): string
    {
        return 'Invitation à rejoindre '.$this->companyName.' sur KORI CAISSE';
    }

    public function companyId(): int
    {
        return $this->companyIdValue;
    }

    protected function dedupBase(): string
    {
        return 'invitation:'.$this->invitationUuid;
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Vous êtes invité(e) sur KORI CAISSE',
            'intro' => [$this->inviterName.' vous invite à rejoindre « '.$this->companyName.' » en tant que '.mb_strtolower($this->roleLabel).'.'],
            'action' => ['label' => 'Accepter l\'invitation', 'url' => route('invitations.show', $this->token)],
            'outro' => ['Ce lien est personnel et expire dans 7 jours.'],
        ];
    }
}
