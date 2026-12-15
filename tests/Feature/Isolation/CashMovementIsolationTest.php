<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Isolation LOT 02 — mouvements / catégories / tiers (R-ENT-01, R-ENT-02) [SC-02-04].
 */
beforeEach(function () {
    $this->companyB = Company::factory()->create(['name' => 'Entreprise B']);
    $ownerB = CompanyFactory::addMember($this->companyB, Role::Owner);
    $this->registerB = CashRegister::factory()->forCompany($this->companyB)->create(['code' => 'SECRET-B']);
    $sessionB = CashSession::factory()->forRegister($this->registerB, $ownerB)->create();
    $this->movementB = inCompany($this->companyB, fn () => CashMovement::factory()
        ->forSession($sessionB, $ownerB)
        ->create(['label' => 'Secret B', 'number' => 'E-SECRET-00001']));
    $this->categoryB = inCompany($this->companyB, fn () => MovementCategory::factory()
        ->forCompany($this->companyB)
        ->create(['code' => 'SECRET', 'name' => 'Catégorie secrète']));
    $this->partyB = inCompany($this->companyB, fn () => Party::factory()
        ->forCompany($this->companyB)
        ->create(['name' => 'Tiers secret']));

    [$this->userA, $this->companyA] = actingAsMember(Role::Owner);
});

it('[SC-02-04] renvoie 404 sur les ressources mouvements d\'une autre entreprise', function (string $method, string $uri, array $data = []) {
    $map = [
        '{movement}' => $this->movementB->uuid,
        '{category}' => $this->categoryB->uuid,
        '{party}' => $this->partyB->uuid,
        '{register}' => $this->registerB->uuid,
    ];
    $uri = strtr($uri, $map);
    array_walk_recursive($data, function (mixed &$value) use ($map): void {
        if (is_string($value)) {
            $value = strtr($value, $map);
        }
    });

    $this->json($method, $uri, $data, ['X-Inertia' => 'true'])->assertNotFound();
})->with([
    ['GET', '/mouvements/{movement}'],
    ['POST', '/mouvements/{movement}/contre-passation', ['note' => 'Pirate']],
    ['GET', '/mouvements/{movement}/bon.pdf'],
    ['PUT', '/categories-mouvements/{category}', ['code' => 'X', 'name' => 'X', 'direction' => 'both']],
    ['PUT', '/tiers/{party}', ['type' => 'other', 'name' => 'Pirate']],
    ['POST', '/mouvements', [
        'register_uuid' => '{register}',
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 1000,
        'label' => 'Pirate',
    ]],
]);

it('[SC-02-04] ne liste aucun mouvement ni référentiel de B depuis A', function () {
    $registerA = CashRegister::factory()->forCompany($this->companyA)->create(['code' => 'A-01']);
    $sessionA = CashSession::factory()->forRegister($registerA, $this->userA)->create();
    inCompany($this->companyA, fn () => CashMovement::factory()
        ->forSession($sessionA, $this->userA)
        ->create(['label' => 'Mouvement A', 'number' => 'E-A-00001']));

    $this->get('/mouvements')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('movements.data', 1)
        ->where('movements.data.0.label', 'Mouvement A'));

    $this->get('/mouvements')->assertDontSee('Secret B')->assertDontSee('E-SECRET');

    $this->get('/categories-mouvements')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('categories', fn ($cats) => collect($cats)->every(fn ($c) => $c['code'] !== 'SECRET')));

    $this->get('/tiers')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('parties', fn ($parties) => collect($parties)->every(fn ($p) => $p['name'] !== 'Tiers secret')));
});
