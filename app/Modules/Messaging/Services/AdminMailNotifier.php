<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Services;

use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Messaging\Notifications\KoriNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Destinataire unique des alertes commerciales / plateforme (R-MSG-08).
 * Source : SiteSetting leads_notify_email (CMS SEO Super Admin).
 */
final class AdminMailNotifier
{
    public function recipient(): ?string
    {
        $notifyTo = SiteSetting::getValue('leads_notify_email');

        return is_string($notifyTo) && filter_var($notifyTo, FILTER_VALIDATE_EMAIL)
            ? mb_strtolower($notifyTo)
            : null;
    }

    public function notify(KoriNotification $notification): bool
    {
        $to = $this->recipient();
        if ($to === null) {
            return false;
        }

        Notification::route('mail', $to)->notify($notification);

        return true;
    }
}
