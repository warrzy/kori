<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Audit\AuditLogger;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Core\Tenancy\MissingCompanyContext;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Database\Factories\CompanyFactory;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * SC-01-14 : un utilisateur de l'entreprise A n'accède jamais aux données de B (R-ENT-01, R-ENT-02).
 */
beforeEach(function () {
    $this->companyB = Company::factory()->create(['name' => 'Entreprise B']);
    $ownerB = CompanyFactory::addMember($this->companyB, Role::Owner);
    $this->memberB = Membership::query()->where('user_id', $ownerB->id)->firstOrFail();
    $this->registerB = CashRegister::factory()->forCompany($this->companyB)->create(['code' => 'SECRET-B']);
    $this->openB = CashSession::factory()->forRegister($this->registerB, $ownerB)->create();
    $registerB2 = CashRegister::factory()->forCompany($this->companyB)->create(['code' => 'SECRET-B2']);
    $this->closedB = CashSession::factory()->forRegister($registerB2, $ownerB)->closed($ownerB)->create();
    inCompany($this->companyB, fn () => app(AuditLogger::class)->log('test.secret', null, [], $this->companyB));

    [$this->userA, $this->companyA] = actingAsMember(Role::Owner);
});

it('[SC-01-14] renvoie 404 sur toute ressource d\'une autre entreprise', function (string $method, string $uri, array $data = []) {
    $uri = strtr($uri, [
        '{register}' => $this->registerB->uuid,
        '{open}' => $this->openB->uuid,
        '{closed}' => $this->closedB->uuid,
        '{member}' => $this->memberB->uuid,
    ]);

    $this->json($method, $uri, $data, ['X-Inertia' => 'true'])->assertNotFound();
})->with([
    ['GET', '/caisses/{register}'],
    ['GET', '/caisses/{register}/modifier'],
    ['PUT', '/caisses/{register}', ['code' => 'PIRATE', 'name' => 'Pirate']],
    ['PATCH', '/caisses/{register}/statut', ['active' => false]],
    ['GET', '/caisses/{register}/ouverture'],
    ['POST', '/caisses/{register}/sessions', ['amount' => 1000]],
    ['GET', '/sessions/{open}'],
    ['GET', '/sessions/{open}/cloture'],
    ['POST', '/sessions/{open}/cloture', ['amount' => 1000]],
    ['POST', '/sessions/{closed}/validation'],
    ['PATCH', '/membres/{member}/role', ['role' => 'cashier']],
    ['PATCH', '/membres/{member}/statut', ['active' => false]],
]);

it('[SC-01-14] ne montre aucune donnée de B dans les listes de A', function () {
    CashRegister::factory()->forCompany($this->companyA)->create(['code' => 'A-01']);

    $this->get('/caisses')->assertInertia(fn (Assert $page) => $page->has('registers', 1)->where('registers.0.code', 'A-01'));
    $this->get('/sessions')->assertInertia(fn (Assert $page) => $page->has('sessions.data', 0)->has('registers', 1));
    $this->get('/membres')->assertInertia(fn (Assert $page) => $page->has('members', 1));
    $this->get('/journal-audit')->assertInertia(fn (Assert $page) => $page
        ->where('logs.data', fn ($logs) => collect($logs)->every(fn ($l) => $l['action'] !== 'test.secret')));
    $this->get('/tableau-de-bord')->assertInertia(fn (Assert $page) => $page
        ->where('stats.open_sessions', 0)
        ->where('stats.to_validate', 0)
        ->where('stats.active_registers', 1));

    $this->get('/caisses')->assertDontSee('SECRET-B');
});

it('[SC-01-14] ne modifie aucune donnée de B après une tentative', function () {
    $this->json('PUT', '/caisses/'.$this->registerB->uuid, ['code' => 'PIRATE', 'name' => 'Pirate']);
    $this->json('POST', '/sessions/'.$this->openB->uuid.'/cloture', ['amount' => 0]);

    expect($this->registerB->refresh()->code)->toBe('SECRET-B')
        ->and($this->openB->refresh()->isOpen())->toBeTrue();
});

it('échoue fermé sans entreprise active (R-ENT-01)', function () {
    app(CurrentCompany::class)->clear();

    expect(CashRegister::query()->count())->toBe(0)
        ->and(CashSession::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);

    expect(fn () => CashRegister::query()->create(['code' => 'X-1', 'name' => 'X', 'currency' => 'XOF']))
        ->toThrow(MissingCompanyContext::class);
});

it('empêche une ligne de changer d\'entreprise', function () {
    expect(fn () => $this->registerB->forceFill(['company_id' => $this->companyA->id])->save())->toThrow(LogicException::class);
});

it('refuse en base une session rattachée à la caisse d\'une autre entreprise', function () {
    // Clé étrangère composite (company_id, cash_register_id).
    expect(fn () => CashSession::factory()->forRegister($this->registerB, $this->userA)->create(['company_id' => $this->companyA->id, 'sequence' => 9]))
        ->toThrow(QueryException::class);
});
