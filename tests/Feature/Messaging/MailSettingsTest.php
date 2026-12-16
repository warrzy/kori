<?php

declare(strict_types=1);

use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Platform\Models\PlatformSetting;

it('[SC-MSG-01] enregistre la config SMTP Super Admin sans renvoyer le mot de passe', function () {
    actingAsPlatformAdmin();

    $this->put('/super-admin/emails', [
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'mailpit',
        'host' => 'mailpit',
        'port' => 1025,
        'encryption' => 'none',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'kori',
        'password' => 'SecretSmtp2026!',
    ])->assertRedirect()->assertSessionHas('success');

    $settings = app(MailSettings::class)->all();
    expect($settings['host'])->toBe('mailpit')
        ->and($settings['password_set'])->toBeTrue()
        ->and(array_key_exists('password', $settings))->toBeFalse();

    $this->get('/super-admin/emails')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Platform/Emails')
        ->where('settings.password_set', true)
        ->where('settings.host', 'mailpit')
        ->missing('settings.password')
        ->where('sandboxForced', true));

    $setting = PlatformSetting::query()->where('key', 'mail')->firstOrFail();
    // Cast encrypted : attribut hydraté = clair ; attribut brut en base ≠ clair ; hidden à la sérialisation.
    expect($setting->toArray())->not->toHaveKey('secret')
        ->and($setting->getAttributes()['secret'] ?? null)->not->toBe('SecretSmtp2026!')
        ->and($setting->getAttributes()['secret'] ?? null)->not->toBeNull();
});

it('[SC-MSG-01] refuse un hôte SMTP hors liste autorisée', function () {
    actingAsPlatformAdmin();

    $this->put('/super-admin/emails', [
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'hostinger',
        'host' => 'smtp.evil.example',
        'port' => 465,
        'encryption' => 'smtps',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'x',
        'password' => 'y',
    ])->assertSessionHasErrors(['host']);
});

it('[SC-MSG-01] un membre client n’accède pas à /super-admin/emails', function () {
    actingAsMember();

    $this->get('/super-admin/emails')->assertNotFound();
});
