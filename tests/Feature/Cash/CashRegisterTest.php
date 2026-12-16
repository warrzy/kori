<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

it('[SC-01-07] crée puis modifie une caisse', function () {
    [, $company] = actingAsMember(Role::Manager);

    $this->get('/caisses/nouvelle')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Cash/Registers/Form'));

    $this->post('/caisses', ['code' => 'caisse-01', 'name' => 'Caisse principale', 'account_code' => '5711'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $register = inCompany($company, fn () => CashRegister::query()->where('code', 'CAISSE-01')->firstOrFail());
    expect($register->account_code)->toBe('5711')
        ->and($register->currency)->toBe($company->currency)
        ->and($register->is_active)->toBeTrue();

    $this->get("/caisses/{$register->uuid}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Registers/Show')
        ->where('register.code', 'CAISSE-01')
        ->where('can.open', true));

    $this->put("/caisses/{$register->uuid}", ['code' => 'CAISSE-01', 'name' => 'Caisse du hall', 'account_code' => '5711'])
        ->assertSessionHasNoErrors();
    expect($register->refresh()->name)->toBe('Caisse du hall');

    expect(inCompany($company, fn () => AuditLog::query()->whereIn('action', ['cash_register.created', 'cash_register.updated'])->count()))->toBe(2);
});

it('conserve plafond et seuil si omis à la mise à jour (R-MOV-10)', function () {
    [, $company] = actingAsMember(Role::Owner);

    $this->post('/caisses', [
        'code' => 'PLAF-01',
        'name' => 'Caisse plafonnée',
        'account_code' => '571',
        'cash_ceiling' => 100_000,
        'cash_alert_threshold' => 80_000,
    ])->assertSessionHasNoErrors();

    $register = inCompany($company, fn () => CashRegister::query()->where('code', 'PLAF-01')->firstOrFail());
    expect($register->cash_ceiling)->toBe(100_000)
        ->and($register->cash_alert_threshold)->toBe(80_000);

    // Mise à jour sans les clés plafond/seuil → ne pas les effacer.
    $this->put("/caisses/{$register->uuid}", [
        'code' => 'PLAF-01',
        'name' => 'Caisse plafonnée renommée',
        'account_code' => '571',
    ])->assertSessionHasNoErrors();

    $register->refresh();
    expect($register->name)->toBe('Caisse plafonnée renommée')
        ->and($register->cash_ceiling)->toBe(100_000)
        ->and($register->cash_alert_threshold)->toBe(80_000);
});

it('[SC-01-07] utilise le compte 571 par défaut (R-CAI-02)', function () {
    [, $company] = actingAsMember(Role::Owner);

    $this->post('/caisses', ['code' => 'C-1', 'name' => 'Caisse'])->assertSessionHasNoErrors();
    expect(inCompany($company, fn () => CashRegister::query()->value('account_code')))->toBe('571');
});

it('[SC-01-07] refuse un code dupliqué ou un compte hors classe 57 (R-CAI-01, R-CAI-02)', function () {
    [, $company] = actingAsMember(Role::Owner);
    CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-01']);

    $this->post('/caisses', ['code' => 'CAISSE-01', 'name' => 'Doublon', 'account_code' => '521'])
        ->assertSessionHasErrors([
            'code' => 'Ce code de caisse est déjà utilisé dans votre entreprise.',
            'account_code' => 'Le compte doit appartenir à la classe 57 du plan SYSCOHADA (ex. 571, 5711).',
        ]);

    $this->post('/caisses', ['code' => 'É!', 'name' => 'X'])->assertSessionHasErrors(['code', 'name']);
});

it('[SC-01-07] autorise le même code dans deux entreprises différentes', function () {
    [, $company] = actingAsMember(Role::Owner);
    CashRegister::factory()->create(['code' => 'CAISSE-01']); // autre entreprise

    $this->post('/caisses', ['code' => 'CAISSE-01', 'name' => 'Caisse'])->assertSessionHasNoErrors();
});

it('réserve la gestion des caisses aux responsables (R-ROL-02)', function (Role $role) {
    [, $company] = actingAsMember($role);
    $register = CashRegister::factory()->forCompany($company)->create();

    $this->get('/caisses/nouvelle')->assertForbidden();
    $this->post('/caisses', ['code' => 'X-1', 'name' => 'X'])->assertForbidden();
    $this->put("/caisses/{$register->uuid}", ['code' => 'X-1', 'name' => 'X'])->assertForbidden();
    $this->patch("/caisses/{$register->uuid}/statut", ['active' => false])->assertForbidden();
})->with([Role::Cashier, Role::Accountant]);

it('[SC-01-08] affecte un caissier qui ne voit que ses caisses (R-CAI-05)', function () {
    [, $company] = actingAsMember(Role::Manager);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $mine = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-01']);
    $other = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-02']);

    $this->put("/caisses/{$mine->uuid}", ['code' => 'CAISSE-01', 'name' => $mine->name, 'cashier_ids' => [$cashier->id]])
        ->assertSessionHasNoErrors();
    expect($mine->isAssignedTo($cashier))->toBeTrue();

    $this->actingAs($cashier);
    $this->get('/caisses')->assertInertia(fn (Assert $page) => $page
        ->has('registers', 1)->where('registers.0.code', 'CAISSE-01')
        ->where('can.create', false));
    $this->get("/caisses/{$mine->uuid}")->assertOk();
    $this->get("/caisses/{$other->uuid}")->assertForbidden();
});

it('[SC-01-08] refuse d\'affecter une personne extérieure ou désactivée (R-CAI-05)', function () {
    [, $company] = actingAsMember(Role::Manager);
    $register = CashRegister::factory()->forCompany($company)->create();
    $outsider = CompanyFactory::addMember(Company::factory()->create(), Role::Cashier);
    $inactive = CompanyFactory::addMember($company, Role::Cashier, active: false);

    foreach ([$outsider, $inactive] as $user) {
        $this->put("/caisses/{$register->uuid}", ['code' => $register->code, 'name' => $register->name, 'cashier_ids' => [$user->id]])
            ->assertSessionHasErrors(['cashier_ids' => 'Seuls les membres actifs de l\'entreprise peuvent être affectés à une caisse.']);
    }
    expect($register->cashiers()->count())->toBe(0);
});

it('[SC-01-09] désactive une caisse qui ne peut plus être ouverte (R-CAI-03)', function () {
    [, $company] = actingAsMember(Role::Manager);
    $register = CashRegister::factory()->forCompany($company)->create();

    $this->patch("/caisses/{$register->uuid}/statut", ['active' => false])->assertSessionHasNoErrors();
    expect($register->refresh()->is_active)->toBeFalse();

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000])
        ->assertSessionHasErrors(['register' => 'Cette caisse est désactivée : elle ne peut pas être ouverte.']);

    $this->patch("/caisses/{$register->uuid}/statut", ['active' => true])->assertSessionHasNoErrors();
    expect($register->refresh()->is_active)->toBeTrue();
});

it('[SC-01-09] refuse de désactiver une caisse ouverte (R-CAI-04)', function () {
    [$user, $company] = actingAsMember(Role::Manager);
    $register = CashRegister::factory()->forCompany($company)->create();
    CashSession::factory()->forRegister($register, $user)->create();

    $this->patch("/caisses/{$register->uuid}/statut", ['active' => false])
        ->assertSessionHasErrors(['register' => 'Clôturez la session en cours avant de désactiver cette caisse.']);
    expect($register->refresh()->is_active)->toBeTrue();
});
