<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Notifications;

final class MemberAddedNotification extends KoriNotification
{
    public function __construct(public readonly int $companyIdValue, public readonly string $companyName, public readonly string $roleLabel, public readonly string $membershipUuid) {}

    public function type(): string
    {
        return 'member.added';
    }

    protected function subject(): string
    {
        return 'Accès à '.$this->companyName.' sur KORI CAISSE';
    }

    public function companyId(): int
    {
        return $this->companyIdValue;
    }

    protected function dedupBase(): string
    {
        return 'member-added:'.$this->membershipUuid;
    }

    protected function content(object $notifiable): array
    {
        return [
            'title' => 'Nouvel accès sur KORI CAISSE',
            'intro' => ['Vous avez maintenant accès à « '.$this->companyName.' » en tant que '.mb_strtolower($this->roleLabel).'. Connectez-vous avec votre compte habituel.'],
            'action' => ['label' => 'Se connecter', 'url' => route('login')],
        ];
    }
}
