<?php

declare(strict_types=1);

use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Platform\Models\PlatformSetting;

it('force le mailer journal en bac à sable sans envoi SMTP réel (R-MSG-03)', function () {
    config(['mail.default' => 'smtp', 'kori.mail.sandbox_mailer' => null]);

    PlatformSetting::query()->create([
        'key' => MailSettings::KEY,
        'value' => [
            'enabled' => true,
            'sandbox' => true,
            'host' => 'smtp.hostinger.com',
            'port' => 465,
            'encryption' => 'smtps',
        ],
    ]);

    app(MailConfigurator::class)->apply();

    expect(config('mail.default'))->toBe('log');
});

it('utilise le mailer sandbox Mailpit lorsqu\'il est configuré', function () {
    config(['mail.default' => 'smtp', 'kori.mail.sandbox_mailer' => 'mailpit']);

    PlatformSetting::query()->create([
        'key' => MailSettings::KEY,
        'value' => ['enabled' => true, 'sandbox' => true, 'host' => 'mailpit', 'port' => 1025, 'encryption' => 'none'],
    ]);

    app(MailConfigurator::class)->apply();

    expect(config('mail.default'))->toBe('mailpit');
});
