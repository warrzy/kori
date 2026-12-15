<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Listeners;

use App\Models\User;
use App\Modules\Cash\Events\CashSessionClosed;
use App\Modules\Cash\Events\CashSessionOpened;
use App\Modules\Cash\Events\CashSessionValidated;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Messaging\Notifications\CashSessionNotification;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Notifications de caisse, déclenchées par les événements de domaine du module Cash.
 */
final class SendCashNotifications
{
    public function opened(CashSessionOpened $event): void
    {
        $s = $event->session;
        $this->send(CashSessionNotification::OPENED, $s, $this->withPermission($s, Permission::SessionsOperateAll, exclude: $s->opened_by));
    }

    public function closed(CashSessionClosed $event): void
    {
        $s = $event->session;
        $this->send(CashSessionNotification::CLOSED, $s, $this->withPermission($s, Permission::SessionsOperateAll, exclude: $s->closed_by));
        $this->send(CashSessionNotification::VALIDATION_REQUESTED, $s, $this->withPermission($s, Permission::SessionsValidate, exclude: $s->closed_by));

        if ((int) $s->closing_difference !== 0) {
            $this->send(CashSessionNotification::DIFFERENCE, $s, $this->withPermission($s, Permission::SessionsValidate));
        }
    }

    public function validated(CashSessionValidated $event): void
    {
        $s = $event->session;
        $ids = array_values(array_unique(array_filter([$s->closed_by, $s->opened_by])));
        $this->send(CashSessionNotification::VALIDATED, $s, User::query()->whereIn('id', $ids)->where('id', '!=', $s->validated_by)->get());
    }

    /**
     * @return Collection<int, User>
     */
    private function withPermission(CashSession $session, Permission $permission, ?int $exclude = null): Collection
    {
        return Membership::query()
            ->where('company_id', $session->company_id)
            ->where('is_active', true)
            ->with('user')
            ->get()
            ->filter(fn (Membership $m) => $m->role->can($permission) && $m->user_id !== $exclude)
            ->map(fn (Membership $m) => $m->user)
            ->values();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function send(string $kind, CashSession $session, Collection $users): void
    {
        foreach ($users as $user) {
            Notification::send($user, new CashSessionNotification($kind, $session));
        }
    }
}
