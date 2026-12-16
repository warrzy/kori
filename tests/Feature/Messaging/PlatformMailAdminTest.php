<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Role;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Platform\Models\PlatformSetting;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

it('refuse la messagerie Super Admin aux non-administrateurs (404)', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    $this->actingAs($user)->get('/super-admin/emails')->assertNotFound();
});

it('affiche la console messagerie Super Admin sans exposer le mot de passe SMTP (R-MSG-04)', function () {
    actingAsPlatformAdmin();

    $this->get('/super-admin/emails')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Platform/Emails')
        ->has('settings')
        ->where('settings.password_set', fn ($v) => is_bool($v))
        ->missing('settings.password')
        ->has('logs')
        ->has('types'));
});

it('enregistre les réglages SMTP autorisés en bac à sable', function () {
    actingAsPlatformAdmin();

    $this->put('/super-admin/emails', [
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'mailpit',
        'host' => 'mailpit',
        'port' => 1025,
        'encryption' => 'none',
        'from_address' => 'noreply@koricaisse.test',
        'from_name' => 'KORI CAISSE Recette',
        'username' => '',
        'password' => '',
    ])->assertRedirect()->assertSessionHas('success');

    $setting = PlatformSetting::query()->where('key', MailSettings::KEY)->first();
    expect($setting)->not->toBeNull();
    expect($setting->value)->toMatchArray([
        'enabled' => true,
        'sandbox' => true,
        'host' => 'mailpit',
        'port' => 1025,
    ]);
    expect($setting->secret)->toBeNull();
});

it('refuse un serveur SMTP non listé (R-MSG-03)', function () {
    actingAsPlatformAdmin();

    $this->from('/super-admin/emails')->put('/super-admin/emails', [
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'hostinger',
        'host' => 'smtp.malveillant.example',
        'port' => 587,
        'encryption' => 'tls',
        'from_address' => 'noreply@koricaisse.test',
        'from_name' => 'KORI',
        'username' => '',
        'password' => '',
    ])->assertRedirect('/super-admin/emails')->assertSessionHasErrors(['host']);
});

it('met en file un e-mail de test Super Admin (mailer array en CI)', function () {
    $admin = actingAsPlatformAdmin();

    $this->post('/super-admin/emails/test-envoi')->assertRedirect()->assertSessionHas('success');

    expect(MailLog::query()->where('recipient', $admin->email)->where('type', 'platform.smtp_test')->exists())->toBeTrue();
});
