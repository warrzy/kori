<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class InvitationAcceptedNotification extends KoriNotification
{
    public function __construct(public readonly int $companyIdValue, public readonly string $companyName, public readonly string $memberName, public readonly string $invitationUuid) {}

    public function type(): string
    {
        return 'member.invitation_accepted';
    }

    protected function subject(): string
    {
        return $this->memberName.' a rejoint '.$this->companyName;
    }

    public function companyId(): ?int
    {
        return $this->companyIdValue;
    }

    protected function dedupBase(): ?string
    {
        return 'accepted:'.$this->invitationUuid;
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Invitation acceptée',
            'intro' => [$this->memberName.' a accepté votre invitation et a désormais accès à « '.$this->companyName.' ».'],
            'action' => ['label' => 'Voir les membres', 'url' => route('members.index')],
        ];
    }
}
