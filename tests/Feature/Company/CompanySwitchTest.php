<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

it('[SC-01-15] change d\'entreprise active et voit ses données (R-ENT-06)', function () {
    [$user, $a] = actingAsMember(Role::Owner);
    $b = Company::factory()->create(['name' => 'Entreprise B']);
    CompanyFactory::addMember($b, Role::Manager, $user);

    CashRegister::factory()->forCompany($a)->create(['code' => 'A-01']);
    CashRegister::factory()->forCompany($b)->create(['code' => 'B-01']);

    $this->get('/caisses')->assertInertia(fn (Assert $page) => $page
        ->has('registers', 1)->where('registers.0.code', 'A-01')
        ->has('auth.companies', 2));

    $this->put('/entreprise-active', ['company' => $b->uuid])->assertRedirect(route('dashboard'));
    expect($user->refresh()->current_company_id)->toBe($b->id);

    $this->get('/caisses')->assertInertia(fn (Assert $page) => $page
        ->has('registers', 1)->where('registers.0.code', 'B-01')
        ->where('auth.role.value', 'manager'));
});

it('[SC-01-15] refuse d\'activer une entreprise dont on n\'est pas membre actif', function () {
    [$user] = actingAsMember(Role::Owner);
    $other = Company::factory()->create();
    $inactive = Company::factory()->create();
    CompanyFactory::addMember($inactive, Role::Cashier, $user, active: false);

    $this->put('/entreprise-active', ['company' => $other->uuid])->assertNotFound();
    $this->put('/entreprise-active', ['company' => $inactive->uuid])->assertNotFound();
});
