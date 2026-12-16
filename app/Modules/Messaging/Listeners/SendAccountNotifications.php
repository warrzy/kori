<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Listeners;

use App\Models\User;
use App\Modules\Billing\Events\SubscriptionSuspended;
use App\Modules\Core\Authorization\Role;
use App\Modules\Messaging\Notifications\CompanyRegisteredAdminNotification;
use App\Modules\Messaging\Notifications\PasswordChangedNotification;
use App\Modules\Messaging\Notifications\SubscriptionSuspendedNotification;
use App\Modules\Messaging\Notifications\WelcomeNotification;
use App\Modules\Messaging\Services\AdminMailNotifier;
use App\Modules\Tenancy\Events\CompanyRegistered;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Auth\Events\PasswordReset;

final class SendAccountNotifications
{
    public function __construct(private readonly AdminMailNotifier $adminMail) {}

    public function registered(CompanyRegistered $event): void
    {
        $event->owner->notify(new WelcomeNotification($event->company->id, $event->company->name));
        // R-MSG-08 — alerte équipe (même destinataire que contact / démo / souscription).
        $this->adminMail->notify(new CompanyRegisteredAdminNotification($event->company, $event->owner));
    }

    public function passwordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $event->user->notify(new PasswordChangedNotification);
        }
    }

    public function suspended(SubscriptionSuspended $event): void
    {
        $owners = Membership::query()->where('company_id', $event->company->id)
            ->where('is_active', true)->where('role', Role::Owner->value)->with('user')->get();
        foreach ($owners as $m) {
            $m->user->notify(new SubscriptionSuspendedNotification($event->company->id, $event->company->name, $event->reason));
        }
    }
}
