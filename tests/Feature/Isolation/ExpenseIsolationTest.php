<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Role;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * [SC-04-05] Isolation des demandes de dépenses (R-ENT-01, R-ENT-02).
 */
beforeEach(function () {
    $this->companyB = Company::factory()->create(['name' => 'Entreprise B']);
    $ownerB = CompanyFactory::addMember($this->companyB, Role::Owner);
    $this->expenseB = inCompany($this->companyB, fn () => ExpenseRequest::factory()
        ->forCompany($this->companyB, $ownerB)
        ->submitted()
        ->create(['label' => 'Secret B', 'reference' => 'DEP-99999']));

    [$this->userA, $this->companyA] = actingAsMember(Role::Owner);
});

it('[SC-04-05] renvoie 404 sur une demande d\'une autre entreprise', function () {
    $this->get('/depenses/'.$this->expenseB->uuid)->assertNotFound();
    $this->post('/depenses/'.$this->expenseB->uuid.'/validation')->assertNotFound();
});

it('[SC-04-05] ne liste aucune demande de B depuis A', function () {
    inCompany($this->companyA, fn () => ExpenseRequest::factory()
        ->forCompany($this->companyA, $this->userA)
        ->create(['label' => 'Demande A', 'reference' => 'DEP-00001']));

    $this->get('/depenses')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('requests.data', 1)
        ->where('requests.data.0.label', 'Demande A')
        ->where('requests.data.0.reference', 'DEP-00001'));

    $this->get('/depenses')->assertDontSee('Secret B');
});
