<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use App\Modules\Messaging\Notifications\KoriNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Destinataires des alertes commerciales / plateforme (R-MSG-08).
 * Rôles admin / commercial / support + toggles par événement (PlatformSetting mail).
 */
final class AdminMailNotifier
{
    public function __construct(private readonly MailSettings $settings) {}

    /**
     * @return list<string>
     */
    public function recipientsFor(string $type): array
    {
        $all = $this->settings->all();
        $events = $all['admin_events'][$type] ?? null;
        if ($events === null) {
            // Types hors catalogue admin : commercial (compat leads_notify_email).
            $fallback = $all['recipients']['commercial'];

            return $fallback !== '' ? [$fallback] : [];
        }

        $emails = [];
        foreach (MailSettings::RECIPIENT_ROLES as $role) {
            if (! ($events[$role] ?? false)) {
                continue;
            }
            $email = $all['recipients'][$role] ?? '';
            if ($email !== '') {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }

    public function notify(KoriNotification $notification): bool
    {
        $recipients = $this->recipientsFor($notification->type());
        if ($recipients === []) {
            return false;
        }

        foreach ($recipients as $to) {
            $copy = clone $notification;
            $copy->id = (string) Str::uuid();
            Notification::route('mail', $to)->notify($copy);
        }

        return true;
    }
}
