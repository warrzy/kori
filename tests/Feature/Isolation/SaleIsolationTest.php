<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Role;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * [SC-SAL-05] Isolation des ventes (R-ENT-01, R-ENT-02).
 */
beforeEach(function () {
    $this->companyB = Company::factory()->create(['name' => 'Entreprise B']);
    $ownerB = CompanyFactory::addMember($this->companyB, Role::Owner);
    $this->saleB = inCompany($this->companyB, fn () => Sale::factory()
        ->forCompany($this->companyB, $ownerB)
        ->withLine('Secret B', 1, 5_000)
        ->create(['status' => SaleStatus::Draft, 'customer_label' => 'Secret B']));

    [$this->userA, $this->companyA] = actingAsMember(Role::Owner);
});

it('[SC-SAL-05] renvoie 404 sur une vente d\'une autre entreprise', function () {
    $this->get('/ventes/'.$this->saleB->uuid)->assertNotFound();
    $this->post('/ventes/'.$this->saleB->uuid.'/finalisation', [
        'payment_method' => 'other',
    ])->assertNotFound();
});

it('[SC-SAL-05] ne liste aucune vente de B depuis A', function () {
    inCompany($this->companyA, fn () => Sale::factory()
        ->forCompany($this->companyA, $this->userA)
        ->withLine('Vente A', 1, 1_000)
        ->create(['customer_label' => 'Client A']));

    $this->get('/ventes')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('sales.data', 1)
        ->where('sales.data.0.customer_label', 'Client A'));

    $this->get('/ventes')->assertDontSee('Secret B');
});
