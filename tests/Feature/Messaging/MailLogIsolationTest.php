<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Role;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;

it('[SC-MSG-04] isole l’historique messagerie par entreprise', function () {
    [$ownerA, $companyA] = actingAsMember(Role::Owner);
    $companyB = Company::factory()->create();
    CompanyFactory::addMember($companyB, Role::Owner);

    MailLog::factory()->forCompanyId($companyA->id)->create([
        'recipient' => $ownerA->email,
        'subject' => 'Privé A',
        'dedup_key' => 'account.welcome:welcome:'.$ownerA->email,
    ]);
    MailLog::factory()->forCompanyId($companyB->id)->create([
        'recipient' => 'secret-b@kori.test',
        'subject' => 'Secret B',
        'dedup_key' => 'account.welcome:welcome:secret-b@kori.test',
    ]);
    MailLog::factory()->create([
        'subject' => 'Plateforme',
        'type' => 'platform.smtp_test',
        'dedup_key' => null,
    ]);

    $this->get('/messagerie')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Company/MailLogs')
        ->has('logs.data', 1)
        ->where('logs.data.0.subject', 'Privé A'));

    // Caissier sans audit.view → 403
    $cashier = CompanyFactory::addMember($companyA, Role::Cashier);
    $cashier->forceFill(['current_company_id' => $companyA->id])->save();
    $this->actingAs($cashier)->get('/messagerie')->assertForbidden();
});

it('[SC-MSG-04] le Super Admin voit l’historique global sans mot de passe SMTP', function () {
    actingAsPlatformAdmin();

    MailLog::factory()->create(['subject' => 'Global 1', 'dedup_key' => 'g1']);
    MailLog::factory()->forCompanyId(Company::factory()->create()->id)->create([
        'subject' => 'Client',
        'dedup_key' => 'g2',
    ]);

    $this->get('/super-admin/emails')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Platform/Emails')
        ->has('logs.data', 2)
        ->missing('settings.password'));
});
