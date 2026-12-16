<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\CashMovements\Enums\MovementStatus;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: User, 1: Company, 2: CashRegister, 3: CashSession}
 */
function cashierWithOpenSession(int $opening = 50_000): array
{
    $company = Company::factory()->create();
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-01']);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    $session = CashSession::factory()->forRegister($register, $cashier)->create([
        'opening_amount' => $opening,
    ]);
    test()->actingAs($cashier);

    return [$cashier, $company, $register, $session];
}

it('[SC-02-01] A — enregistre un encaissement espèces et augmente le solde (R-MOV-01, R-MOV-03)', function () {
    [$cashier, , $register, $session] = cashierWithOpenSession(50_000);

    $this->get('/mouvements/nouveau')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('CashMovements/Movements/Form'));

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 15_000,
        'label' => 'Vente comptoir',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $movement = CashMovement::query()->withoutGlobalScopes()->first();
    expect($movement)->not->toBeNull()
        ->and($movement->type)->toBe(MovementType::Inflow)
        ->and($movement->payment_method)->toBe(PaymentMethod::Cash)
        ->and($movement->amount)->toBe(15_000)
        ->and($movement->cash_session_id)->toBe($session->id)
        ->and($movement->recorded_by)->toBe($cashier->id)
        ->and($movement->status)->toBe(MovementStatus::Posted);

    $expected = app(CashBalanceCalculator::class)->expected($session->fresh());
    expect($expected->amount)->toBe(65_000);

    expect(AuditLog::query()->withoutGlobalScopes()->where('action', 'cash_movement.recorded')->exists())->toBeTrue();
});

it('[SC-02-02] B — refuse un décaissement qui rendrait le solde négatif (R-MOV-04)', function () {
    [, , $register] = cashierWithOpenSession(10_000);

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'cash',
        'amount' => 25_000,
        'label' => 'Trop gros',
    ])->assertSessionHasErrors(['amount']);

    expect(CashMovement::query()->withoutGlobalScopes()->count())->toBe(0);

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'cash',
        'amount' => 4_000,
        'label' => 'Achat fournitures',
    ])->assertSessionHasNoErrors();

    $session = CashSession::query()->withoutGlobalScopes()->firstOrFail();
    expect(app(CashBalanceCalculator::class)->expected($session)->amount)->toBe(6_000);
});

it('[SC-02-03] C — Mobile Money et banque n\'impactent pas le solde espèces (R-MOV-03)', function () {
    [, , $register, $session] = cashierWithOpenSession(40_000);

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'mobile_money',
        'amount' => 20_000,
        'label' => 'Paiement Wave',
    ])->assertSessionHasNoErrors();

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'bank',
        'amount' => 5_000,
        'label' => 'Versement banque',
    ])->assertSessionHasNoErrors();

    expect(CashMovement::query()->withoutGlobalScopes()->count())->toBe(2)
        ->and(app(CashBalanceCalculator::class)->expected($session->fresh())->amount)->toBe(40_000);
});

it('[SC-02-04] D — contre-passe un mouvement et expose le journal (R-MOV-05)', function () {
    [$cashier, $company, $register] = cashierWithOpenSession(30_000);
    $manager = CompanyFactory::addMember($company, Role::Manager);

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 8_000,
        'label' => 'Encaissement à annuler',
    ])->assertSessionHasNoErrors();

    $movement = CashMovement::query()->withoutGlobalScopes()->firstOrFail();

    $this->actingAs($manager);
    $this->post("/mouvements/{$movement->uuid}/contre-passation", [
        'note' => 'Erreur de saisie',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $movement->refresh();
    expect($movement->status)->toBe(MovementStatus::Reversed)
        ->and($movement->reversed_by_id)->not->toBeNull();

    $reversal = CashMovement::query()->withoutGlobalScopes()->where('reverses_id', $movement->id)->firstOrFail();
    expect($reversal->type)->toBe(MovementType::Outflow)
        ->and($reversal->amount)->toBe(8_000);

    $session = CashSession::query()->withoutGlobalScopes()->firstOrFail();
    expect(app(CashBalanceCalculator::class)->expected($session)->amount)->toBe(30_000);

    $this->get('/mouvements')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('CashMovements/Journal/Index')
        ->has('movements.data', 2));

    $this->get('/brouillard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('CashMovements/Journal/Brouillard'));

    // PDF 58/80 mm
    $this->get("/mouvements/{$reversal->uuid}/bon.pdf?width=80")->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    $this->get("/mouvements/{$reversal->uuid}/bon.pdf?width=58")->assertOk();
});

it('refuse un mouvement espèces sans session ouverte (R-MOV-01)', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $register = CashRegister::factory()->forCompany($company)->create();
    $this->actingAs($owner);

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 1_000,
        'label' => 'Sans session',
    ])->assertSessionHasErrors(['session']);
});

it('gère catégories, tiers et justificatif (R-MOV-07, R-MOV-08, R-MOV-09)', function () {
    Storage::fake('local');
    [$cashier, $company, $register] = cashierWithOpenSession();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $this->actingAs($owner);

    $this->post('/categories-mouvements', [
        'code' => 'VENTES',
        'name' => 'Ventes comptant',
        'direction' => 'inflow',
    ])->assertSessionHasNoErrors();

    $this->post('/tiers', [
        'type' => 'customer',
        'name' => 'Client Demo',
        'phone' => '+22507000000',
    ])->assertSessionHasNoErrors();

    $category = MovementCategory::query()->withoutGlobalScopes()->firstOrFail();
    $party = Party::query()->withoutGlobalScopes()->firstOrFail();

    $this->actingAs($cashier);
    $file = UploadedFile::fake()->create('justificatif.pdf', 100, 'application/pdf');

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 2_500,
        'label' => 'Avec pièce',
        'category_uuid' => $category->uuid,
        'party_uuid' => $party->uuid,
        'attachment' => $file,
    ])->assertSessionHasNoErrors();

    $movement = CashMovement::query()->withoutGlobalScopes()->with('attachments')->firstOrFail();
    expect($movement->category_id)->toBe($category->id)
        ->and($movement->party_id)->toBe($party->id)
        ->and($movement->attachments)->toHaveCount(1);
});

it('transfère des espèces entre deux caisses (R-MOV-11)', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $from = CashRegister::factory()->forCompany($company)->create(['code' => 'C-A']);
    $to = CashRegister::factory()->forCompany($company)->create(['code' => 'C-B']);
    CashSession::factory()->forRegister($from, $owner)->create(['opening_amount' => 100_000]);
    CashSession::factory()->forRegister($to, $owner)->create(['opening_amount' => 10_000]);
    $this->actingAs($owner);

    $this->post('/mouvements/transfert', [
        'from_register_uuid' => $from->uuid,
        'to_register_uuid' => $to->uuid,
        'amount' => 20_000,
        'note' => 'Approvisionnement',
    ])->assertSessionHasNoErrors();

    expect(CashMovement::query()->withoutGlobalScopes()->count())->toBe(2);

    $fromSession = CashSession::query()->withoutGlobalScopes()->where('cash_register_id', $from->id)->firstOrFail();
    $toSession = CashSession::query()->withoutGlobalScopes()->where('cash_register_id', $to->id)->firstOrFail();
    expect(app(CashBalanceCalculator::class)->expected($fromSession)->amount)->toBe(80_000)
        ->and(app(CashBalanceCalculator::class)->expected($toSession)->amount)->toBe(30_000);
});

it('respecte le plafond de caisse (R-MOV-10)', function () {
    [, , $register] = cashierWithOpenSession(50_000);
    $register->forceFill(['cash_ceiling' => 55_000])->save();

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 10_000,
        'label' => 'Au-dessus du plafond',
    ])->assertSessionHasErrors(['amount']);
});
