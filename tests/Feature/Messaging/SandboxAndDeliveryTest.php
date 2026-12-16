<?php

declare(strict_types=1);

use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\SmtpTestNotification;
use App\Modules\Messaging\Notifications\WelcomeNotification;
use App\Modules\Messaging\Services\MailConfigurator;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\SmtpTester;
use Illuminate\Support\Facades\Notification;

it('[SC-MSG-02] force le bac à sable hors production même si sandbox est désactivé', function () {
    $admin = actingAsPlatformAdmin();

    app(MailSettings::class)->save([
        'enabled' => true,
        'sandbox' => false,
        'provider' => 'hostinger',
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'smtps',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'user',
    ], 'SecretSmtp2026!');

    config(['kori.mail.allow_real_smtp' => false, 'mail.default' => 'smtp', 'kori.mail.sandbox_mailer' => null]);

    $settings = app(MailSettings::class);
    expect($settings->sandbox())->toBeFalse()
        ->and($settings->isEffectivelySandbox())->toBeTrue();

    app(MailConfigurator::class)->apply();
    expect(config('mail.default'))->not->toBe('smtp');

    Notification::sendNow($admin, new SmtpTestNotification);
    $log = MailLog::query()->where('type', 'platform.smtp_test')->where('recipient', $admin->email)->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->sandbox)->toBeTrue();

    $this->post('/super-admin/emails/test-envoi')
        ->assertRedirect()
        ->assertSessionHas('success', fn (string $m) => str_contains($m, 'bac à sable'));
});

it('[SC-MSG-03] met en file un e-mail de test Super Admin', function () {
    Notification::fake();
    $admin = actingAsPlatformAdmin();

    $this->post('/super-admin/emails/test-envoi')->assertRedirect()->assertSessionHas('success');

    Notification::assertSentTo($admin, SmtpTestNotification::class);
});

it('[SC-MSG-03] historise un envoi sans contenu sensible', function () {
    $admin = actingAsPlatformAdmin();

    Notification::sendNow($admin, new SmtpTestNotification);

    $log = MailLog::query()->where('type', 'platform.smtp_test')->where('recipient', $admin->email)->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBeIn([MailLog::STATUS_QUEUED, MailLog::STATUS_SENT])
        ->and((string) $log->error)->not->toContain('Secret')
        ->and((string) $log->subject)->toContain('KORI');
});

it('[SC-MSG-03] journalise un envoi bienvenue avec company_id et dédoublonnage', function () {
    [$user, $company] = actingAsMember();

    Notification::sendNow($user, new WelcomeNotification($company->id, $company->name));
    Notification::sendNow($user, new WelcomeNotification($company->id, $company->name));

    $logs = MailLog::query()->where('type', 'account.welcome')->where('recipient', $user->email)->get();
    expect($logs)->toHaveCount(1)
        ->and($logs->first()->company_id)->toBe($company->id)
        ->and($logs->first()->dedup_key)->not->toBeNull();
});

it('nettoie les secrets dans les messages d’erreur SMTP', function () {
    $message = SmtpTester::sanitize('AUTH failed for SecretSmtp2026!', 'SecretSmtp2026!');
    expect($message)->not->toContain('SecretSmtp2026!')
        ->and($message)->toContain('••••••');
});
