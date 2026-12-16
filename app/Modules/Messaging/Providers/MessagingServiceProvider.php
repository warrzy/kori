<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Providers;

use App\Modules\Billing\Events\SubscriptionSuspended;
use App\Modules\Cash\Events\CashSessionClosed;
use App\Modules\Cash\Events\CashSessionOpened;
use App\Modules\Cash\Events\CashSessionValidated;
use App\Modules\Messaging\Console\ConfigureMailCommand;
use App\Modules\Messaging\Console\DiagnoseMailCommand;
use App\Modules\Messaging\Console\TestMailCommand;
use App\Modules\Messaging\Listeners\RecordMailDelivery;
use App\Modules\Messaging\Listeners\SendAccountNotifications;
use App\Modules\Messaging\Listeners\SendCashNotifications;
use App\Modules\Messaging\Services\AdminMailNotifier;
use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\NotificationPreferences;
use App\Modules\Tenancy\Events\CompanyRegistered;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class MessagingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailSettings::class);
        $this->app->singleton(NotificationPreferences::class);
        $this->app->singleton(AdminMailNotifier::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ConfigureMailCommand::class,
                TestMailCommand::class,
                DiagnoseMailCommand::class,
            ]);
        }

        Event::listen(NotificationSent::class, [RecordMailDelivery::class, 'sent']);
        Event::listen(NotificationFailed::class, [RecordMailDelivery::class, 'failed']);

        Event::listen(CashSessionOpened::class, [SendCashNotifications::class, 'opened']);
        Event::listen(CashSessionClosed::class, [SendCashNotifications::class, 'closed']);
        Event::listen(CashSessionValidated::class, [SendCashNotifications::class, 'validated']);

        Event::listen(CompanyRegistered::class, [SendAccountNotifications::class, 'registered']);
        Event::listen(PasswordReset::class, [SendAccountNotifications::class, 'passwordReset']);
        Event::listen(SubscriptionSuspended::class, [SendAccountNotifications::class, 'suspended']);

        // Réglages du Super Admin appliqués au démarrage (requêtes et workers).
        if (! $this->app->runningUnitTests()) {
            $this->app->booted(fn () => $this->app->make(MailConfigurator::class)->apply());
        }
    }
}
