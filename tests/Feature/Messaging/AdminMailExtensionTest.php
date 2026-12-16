<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\BillingCycle;
use App\Modules\Billing\Models\Plan;
use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Messaging\Notifications\PlanChangedNotification;
use App\Modules\Messaging\Notifications\SubscriptionIntentAckNotification;
use App\Modules\Messaging\Services\MailSettings;
use Illuminate\Support\Facades\Notification;

it('enregistre destinataires admin/commercial/support et allowlist', function () {
    actingAsPlatformAdmin();

    $this->put('/super-admin/emails', [
        'enabled' => true,
        'sandbox' => true,
        'provider' => 'hostinger',
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'smtps',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'username' => 'smtp@kori.test',
        'password' => null,
        'recipients' => [
            'admin' => 'admin@koricaisse.test',
            'commercial' => 'sales@koricaisse.test',
            'support' => 'support@koricaisse.test',
        ],
        'test_allowlist' => 'preuve@koricaisse.test, autre@exemple.ci',
        'admin_events' => [
            'platform.company_registered' => ['admin' => true, 'commercial' => true, 'support' => false],
            'marketing.lead_received' => ['admin' => false, 'commercial' => true, 'support' => true],
            'marketing.subscription_intent' => ['admin' => true, 'commercial' => true, 'support' => false],
            'marketing.subscription_reminder' => ['admin' => false, 'commercial' => true, 'support' => false],
            'billing.payment_proof' => ['admin' => true, 'commercial' => true, 'support' => false],
            'billing.plan_changed' => ['admin' => true, 'commercial' => false, 'support' => false],
        ],
    ])->assertRedirect()->assertSessionHas('success');

    $settings = app(MailSettings::class)->all();
    expect($settings['recipients']['admin'])->toBe('admin@koricaisse.test')
        ->and($settings['recipients']['commercial'])->toBe('sales@koricaisse.test')
        ->and($settings['test_allowlist'])->toContain('preuve@koricaisse.test')
        ->and($settings['admin_events']['billing.plan_changed']['admin'])->toBeTrue();
});

it('refuse un test SMTP hors allowlist lorsque le bac à sable n’est pas effectif', function () {
    // Hors production : MAIL_ALLOW_REAL_SMTP=true désactive le forçage sandbox (sans activer
    // le middleware session « production » qui invaliderait la requête de test).
    config(['kori.mail.allow_real_smtp' => true]);

    app(MailSettings::class)->save([
        'enabled' => true,
        'sandbox' => false,
        'provider' => 'hostinger',
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'encryption' => 'smtps',
        'from_address' => 'no-reply@kori.test',
        'from_name' => 'KORI CAISSE',
        'test_allowlist' => ['ok@koricaisse.test'],
    ]);

    expect(app(MailSettings::class)->isEffectivelySandbox())->toBeFalse()
        ->and(app(MailSettings::class)->testRecipientAllowed('ok@koricaisse.test'))->toBeTrue()
        ->and(app(MailSettings::class)->testRecipientAllowed('interdit@exemple.ci'))->toBeFalse();

    actingAsPlatformAdmin();
    $this->from('/super-admin/emails')
        ->post('/super-admin/emails/test-envoi', ['to' => 'interdit@exemple.ci'])
        ->assertSessionHasErrors(['to']);
});

it('envoie un accusé prospect et expose le CRM souscription', function () {
    Notification::fake();
    SiteSetting::putValue('leads_notify_email', 'ops@koricaisse.test');
    actingAsPlatformAdmin();

    $intent = SubscriptionIntent::query()->create([
        'current_step' => 9,
        'status' => 'submitted',
        'email' => 'prospect@exemple.ci',
        'company_name' => 'SARL Demo',
        'plan_code' => 'essentiel',
        'billing_cycle' => 'monthly',
        'data' => [],
    ]);

    $this->post('/super-admin/site/souscriptions/'.$intent->uuid.'/accuse')
        ->assertRedirect()
        ->assertSessionHas('success');

    Notification::assertSentOnDemand(SubscriptionIntentAckNotification::class);
    expect($intent->fresh()->status)->toBe('acknowledged');

    $this->get('/super-admin/site/souscriptions')->assertOk()->assertInertia(
        fn ($page) => $page->component('Platform/Site/SubscriptionIntents'),
    );
});

it('notifie le client lors d’un changement d’offre', function () {
    Notification::fake();
    [$owner, $company] = actingAsMember();
    actingAsPlatformAdmin();

    $plan = Plan::query()->where('is_active', true)->first()
        ?? Plan::query()->create([
            'code' => 'test-offre',
            'name' => 'Test',
            'currency' => 'XOF',
            'monthly_price' => 0,
            'yearly_price' => 0,
            'trial_days' => 0,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 99,
            'limits' => [],
            'features' => [],
        ]);

    $this->from('/super-admin/entreprises/'.$company->uuid)
        ->post('/super-admin/entreprises/'.$company->uuid.'/offre', [
            'plan' => $plan->uuid,
            'billing_cycle' => BillingCycle::Monthly->value,
        ])->assertRedirect();

    Notification::assertSentTo($owner, PlanChangedNotification::class);
});
