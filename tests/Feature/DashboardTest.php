<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Role;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

it('[SC-01-17] affiche les indicateurs de l\'entreprise', function () {
    [$owner, $company] = actingAsMember(Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $r1 = CashRegister::factory()->forCompany($company)->create();
    $r2 = CashRegister::factory()->forCompany($company)->create();
    CashRegister::factory()->forCompany($company)->inactive()->create();
    CashSession::factory()->forRegister($r1, $cashier)->create(['sequence' => 2]);
    CashSession::factory()->forRegister($r1, $cashier)->closed($cashier, 9_000, 10_000)->create(['sequence' => 1]);
    CashSession::factory()->forRegister($r2, $cashier)->closed($cashier, 10_250, 10_000)->create();

    $this->get('/tableau-de-bord')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('stats.active_registers', 2)
        ->where('stats.open_sessions', 1)
        ->where('stats.to_validate', 2)
        ->where('stats.month_differences_count', 2)
        ->where('stats.month_differences_total.amount', -750)
        ->has('recentSessions', 3)
        ->where('hasRegisters', true));
});

it('[SC-01-17] limite les indicateurs du caissier à ses caisses', function () {
    [, $company] = actingAsMember(Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $mine = CashRegister::factory()->forCompany($company)->create();
    $other = CashRegister::factory()->forCompany($company)->create();
    $mine->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    CashSession::factory()->forRegister($other, $cashier)->create();

    $this->actingAs($cashier)->get('/tableau-de-bord')->assertInertia(fn (Assert $page) => $page
        ->where('stats.active_registers', 1)
        ->where('stats.open_sessions', 0)
        ->has('recentSessions', 0));
});

it('affiche une page d\'erreur en français', function () {
    actingAsMember(Role::Owner);

    $this->get('/caisses/00000000-0000-0000-0000-000000000000')->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});
