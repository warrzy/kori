<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\SmtpTestNotification;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Platform\Models\PlatformSetting;
use Illuminate\Support\Facades\Notification;

it('[SC-MSG-07] enregistre les commandes kori:mail:configure|test|diagnose', function () {
    $this->artisan('list', ['--raw' => true])
        ->expectsOutputToContain('kori:mail:configure')
        ->expectsOutputToContain('kori:mail:test')
        ->expectsOutputToContain('kori:mail:diagnose')
        ->assertSuccessful();
});

it('[SC-MSG-07] configure le SMTP via CLI sans argument mot de passe (R-MSG-04)', function () {
    putenv('MAIL_PASSWORD=SecretSmtpCli2026!');
    $_ENV['MAIL_PASSWORD'] = 'SecretSmtpCli2026!';

    try {
        $this->artisan('kori:mail:configure', [
            '--provider' => 'mailpit',
            '--host' => 'mailpit',
            '--port' => '1025',
            '--encryption' => 'none',
            '--from-address' => 'no-reply@kori.test',
            '--from-name' => 'KORI CAISSE',
            '--username' => 'kori',
            '--enabled' => '1',
            '--sandbox' => '1',
            '--force' => true,
        ])->assertSuccessful();
    } finally {
        putenv('MAIL_PASSWORD');
        unset($_ENV['MAIL_PASSWORD']);
    }

    $settings = app(MailSettings::class)->all();
    expect($settings['host'])->toBe('mailpit')
        ->and($settings['password_set'])->toBeTrue()
        ->and(array_key_exists('password', $settings))->toBeFalse();

    $setting = PlatformSetting::query()->where('key', 'mail')->firstOrFail();
    expect($setting->getAttributes()['secret'] ?? null)->not->toBe('SecretSmtpCli2026!')
        ->and($setting->getAttributes()['secret'] ?? null)->not->toBeNull();
});

it('[SC-MSG-07] refuse un hôte hors liste via kori:mail:configure', function () {
    $this->artisan('kori:mail:configure', [
        '--provider' => 'hostinger',
        '--host' => 'smtp.evil.example',
        '--port' => '465',
        '--encryption' => 'smtps',
        '--from-address' => 'no-reply@kori.test',
        '--from-name' => 'KORI CAISSE',
        '--force' => true,
    ])->assertFailed();
});

it('[SC-MSG-07] accepte l’hôte Docker kori-mailpit', function () {
    $this->artisan('kori:mail:configure', [
        '--provider' => 'mailpit',
        '--host' => 'kori-mailpit',
        '--port' => '1025',
        '--encryption' => 'none',
        '--from-address' => 'no-reply@kori.test',
        '--from-name' => 'KORI CAISSE',
        '--enabled' => '1',
        '--sandbox' => '1',
        '--force' => true,
    ])->assertSuccessful();

    expect(app(MailSettings::class)->all()['host'])->toBe('kori-mailpit');
});

it('[SC-MSG-07] conserve l’endpoint enregistré si --force sans --host (même fournisseur)', function () {
    app(MailSettings::class)->save([
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'ses',
        'host' => 'email-smtp.eu-central-1.amazonaws.com',
        'port' => 587,
        'encryption' => 'tls',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'AKIAEXAMPLE',
    ]);

    $this->artisan('kori:mail:configure', [
        '--provider' => 'ses',
        '--from-address' => 'ops@kori.test',
        '--from-name' => 'KORI CAISSE',
        '--enabled' => '1',
        '--sandbox' => '1',
        '--force' => true,
    ])->assertSuccessful();

    $settings = app(MailSettings::class)->all();
    expect($settings['host'])->toBe('email-smtp.eu-central-1.amazonaws.com')
        ->and($settings['port'])->toBe(587)
        ->and($settings['encryption'])->toBe('tls')
        ->and($settings['from_address'])->toBe('ops@kori.test');
});

it('[SC-MSG-07] lit MAIL_PASSWORD depuis $_ENV Laravel (sans putenv)', function () {
    unset($_ENV['MAIL_PASSWORD'], $_SERVER['MAIL_PASSWORD']);
    putenv('MAIL_PASSWORD'); // s'assurer que getenv est vide
    $_ENV['MAIL_PASSWORD'] = 'SecretFromDotEnvOnly2026!';

    try {
        $this->artisan('kori:mail:configure', [
            '--provider' => 'mailpit',
            '--host' => 'mailpit',
            '--port' => '1025',
            '--encryption' => 'none',
            '--from-address' => 'no-reply@kori.test',
            '--from-name' => 'KORI CAISSE',
            '--username' => 'kori',
            '--enabled' => '1',
            '--sandbox' => '1',
            '--force' => true,
        ])->assertSuccessful();
    } finally {
        unset($_ENV['MAIL_PASSWORD']);
    }

    expect(app(MailSettings::class)->all()['password_set'])->toBeTrue();
});

it('[SC-MSG-07] ignore MAIL_PASSWORD=null et refuse un --provider inconnu', function () {
    putenv('MAIL_PASSWORD=null');
    $_ENV['MAIL_PASSWORD'] = 'null';

    try {
        $this->artisan('kori:mail:configure', [
            '--provider' => 'inconnu',
            '--host' => 'mailpit',
            '--port' => '1025',
            '--encryption' => 'none',
            '--from-address' => 'no-reply@kori.test',
            '--from-name' => 'KORI CAISSE',
            '--force' => true,
        ])->assertFailed();
    } finally {
        putenv('MAIL_PASSWORD');
        unset($_ENV['MAIL_PASSWORD']);
    }

    expect(app(MailSettings::class)->all()['password_set'])->toBeFalse();
});

it('[SC-MSG-07] refuse --enabled invalide et --to invalide', function () {
    $this->artisan('kori:mail:configure', [
        '--provider' => 'mailpit',
        '--host' => 'mailpit',
        '--port' => '1025',
        '--encryption' => 'none',
        '--from-address' => 'no-reply@kori.test',
        '--from-name' => 'KORI CAISSE',
        '--enabled' => 'tru',
        '--force' => true,
    ])->assertFailed();

    Notification::fake();
    User::factory()->create(['email' => 'admin-fallback@kori.test', 'is_platform_admin' => true]);

    $this->artisan('kori:mail:test', [
        '--send' => true,
        '--to' => 'pas-un-email',
        '--force' => true,
    ])->assertFailed();

    Notification::assertNothingSent();
});

it('[SC-MSG-07] envoie un e-mail de test via kori:mail:test', function () {
    Notification::fake();
    $admin = User::factory()->create([
        'email' => 'smtp-cli@kori.test',
        'is_platform_admin' => true,
    ]);

    $this->artisan('kori:mail:test', [
        '--send' => true,
        '--to' => $admin->email,
        '--force' => true,
    ])->assertSuccessful();

    Notification::assertSentTo($admin, SmtpTestNotification::class);
});

it('[SC-MSG-07] refuse kori:mail:test --send si l’envoi est désactivé', function () {
    Notification::fake();
    app(MailSettings::class)->save([
        'enabled' => false,
        'sandbox' => true,
        'provider' => 'mailpit',
        'host' => 'mailpit',
        'port' => 1025,
        'encryption' => 'none',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
    ]);

    $admin = User::factory()->create([
        'email' => 'smtp-disabled@kori.test',
        'is_platform_admin' => true,
    ]);

    $this->artisan('kori:mail:test', [
        '--send' => true,
        '--to' => $admin->email,
        '--force' => true,
    ])->assertFailed();

    Notification::assertNothingSent();
});

it('[SC-MSG-07] diagnostique sans fuite de secret', function () {
    app(MailSettings::class)->save([
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'mailpit',
        'host' => 'mailpit',
        'port' => 1025,
        'encryption' => 'none',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'kori',
    ], 'SecretSmtpDiagnose!');

    SiteSetting::putValue('leads_notify_email', 'leads@koricaisse.test');

    $this->artisan('kori:mail:diagnose')
        ->expectsOutputToContain('mailpit')
        ->expectsOutputToContain('défini (chiffré)')
        ->expectsOutputToContain('leads@koricaisse.test')
        ->doesntExpectOutputToContain('SecretSmtpDiagnose!')
        ->assertSuccessful();
});

it('[SC-MSG-08] notifie l\'admin à l\'inscription entreprise', function () {
    SiteSetting::putValue('leads_notify_email', 'ops@koricaisse.test');

    $this->post('/inscription', [
        'name' => 'Awa Koné',
        'email' => 'awa.inscription@exemple.ci',
        'password' => 'MotDePasse123',
        'password_confirmation' => 'MotDePasse123',
        'company_name' => 'Boutique Awa',
        'country' => 'CI',
        'terms' => true,
    ])->assertRedirect();

    expectMailSent('awa.inscription@exemple.ci', 'Bienvenue sur KORI CAISSE', 'account.welcome');
    expectMailSent('ops@koricaisse.test', 'Nouvelle inscription — Boutique Awa', 'platform.company_registered');

    $adminLog = MailLog::query()
        ->where('type', 'platform.company_registered')
        ->where('recipient', 'ops@koricaisse.test')
        ->latest('id')
        ->first();
    expect($adminLog)->not->toBeNull()
        ->and((string) $adminLog->error)->not->toContain('MotDePasse');
});
