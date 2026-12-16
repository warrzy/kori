<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;

/**
 * Isolation LOT 03 — clôtures / rapports X-Z (R-ENT-01, R-ENT-02) [SC-03-01].
 */
beforeEach(function () {
    $this->companyB = Company::factory()->create(['name' => 'Entreprise B clôture']);
    $ownerB = CompanyFactory::addMember($this->companyB, Role::Owner);
    $this->registerB = CashRegister::factory()->forCompany($this->companyB)->create(['code' => 'CLOT-B']);
    $this->sessionB = CashSession::factory()->forRegister($this->registerB, $ownerB)->create();

    [$this->userA, $this->companyA] = actingAsMember(Role::Owner);
});

it('[SC-03-01] isole les rapports PDF/Excel et la clôture entre entreprises', function (string $method, string $uri) {
    $uri = strtr($uri, ['{session}' => $this->sessionB->uuid]);

    $this->json($method, $uri, [], ['X-Inertia' => 'true'])->assertNotFound();
})->with([
    'fiche session B' => ['GET', '/sessions/{session}'],
    'formulaire clôture B' => ['GET', '/sessions/{session}/cloture'],
    'clôture B' => ['POST', '/sessions/{session}/cloture'],
    'validation B' => ['POST', '/sessions/{session}/validation'],
    'rapport PDF B' => ['GET', '/sessions/{session}/rapport.pdf'],
    'rapport Excel B' => ['GET', '/sessions/{session}/rapport.xls'],
]);

it('[SC-03-01] n\'affiche jamais la session B dans l\'historique de A', function () {
    $registerA = CashRegister::factory()->forCompany($this->companyA)->create(['code' => 'CLOT-A']);
    CashSession::factory()->forRegister($registerA, $this->userA)->create();

    $this->get('/sessions')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Cash/Sessions/Index')
        ->has('sessions.data', 1)
        ->where('sessions.data.0.register.code', 'CLOT-A'));
});
