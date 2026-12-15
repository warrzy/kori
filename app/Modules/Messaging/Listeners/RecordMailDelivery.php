<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Listeners;

use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\KoriNotification;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Met à jour l'historique (R-MSG-01) à partir des événements Laravel.
 */
final class RecordMailDelivery
{
    public function sent(NotificationSent $event): void
    {
        if ($event->notification instanceof KoriNotification && $event->channel === 'mail') {
            MailLog::query()->where('uuid', $event->notification->id)->update([
                'status' => MailLog::STATUS_SENT,
                'sent_at' => now(),
                'error' => null,
                'mailer' => (string) config('mail.default'),
            ]);
        }
    }

    public function failed(NotificationFailed $event): void
    {
        if ($event->notification instanceof KoriNotification && $event->channel === 'mail') {
            MailLog::query()->where('uuid', $event->notification->id)->update([
                'status' => MailLog::STATUS_FAILED,
                'failed_at' => now(),
            ]);
        }
    }
}
