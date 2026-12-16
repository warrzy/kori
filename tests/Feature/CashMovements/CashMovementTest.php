<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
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

it('contre-passe atomiquement les deux jambes d\'un transfert (R-MOV-11)', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $manager = CompanyFactory::addMember($company, Role::Manager);
    $from = CashRegister::factory()->forCompany($company)->create(['code' => 'T-A']);
    $to = CashRegister::factory()->forCompany($company)->create(['code' => 'T-B']);
    $fromSession = CashSession::factory()->forRegister($from, $owner)->create(['opening_amount' => 100_000]);
    $toSession = CashSession::factory()->forRegister($to, $owner)->create(['opening_amount' => 10_000]);
    $this->actingAs($owner);

    $this->post('/mouvements/transfert', [
        'from_register_uuid' => $from->uuid,
        'to_register_uuid' => $to->uuid,
        'amount' => 25_000,
    ])->assertSessionHasNoErrors();

    $outLeg = CashMovement::query()->withoutGlobalScopes()
        ->where('cash_register_id', $from->id)
        ->where('type', MovementType::Outflow)
        ->firstOrFail();

    $this->actingAs($manager);
    $this->post("/mouvements/{$outLeg->uuid}/contre-passation", [
        'note' => 'Annulation transfert',
    ])->assertSessionHasNoErrors();

    $legs = CashMovement::query()->withoutGlobalScopes()
        ->where('transfer_id', $outLeg->transfer_id)
        ->whereNull('reverses_id')
        ->get();
    expect($legs)->toHaveCount(2)
        ->and($legs->every(fn (CashMovement $m) => $m->status === MovementStatus::Reversed))->toBeTrue();

    $reversals = CashMovement::query()->withoutGlobalScopes()
        ->whereNotNull('reverses_id')
        ->where('transfer_id', $outLeg->transfer_id)
        ->get();
    expect($reversals)->toHaveCount(2);

    expect(app(CashBalanceCalculator::class)->expected($fromSession->fresh())->amount)->toBe(100_000)
        ->and(app(CashBalanceCalculator::class)->expected($toSession->fresh())->amount)->toBe(10_000);
});

it('refuse une contre-passation espèces qui rendrait le solde négatif (R-MOV-04)', function () {
    [$cashier, $company, $register] = cashierWithOpenSession(20_000);
    $manager = CompanyFactory::addMember($company, Role::Manager);

    $this->actingAs($cashier);
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 10_000,
        'label' => 'Encaissement à annuler',
    ])->assertSessionHasNoErrors();

    $inflow = CashMovement::query()->withoutGlobalScopes()
        ->where('type', MovementType::Inflow)
        ->firstOrFail();

    // Solde = 30 000. On vide la caisse → 0. Contre-passer l'encaissement de 10k → −10 000.
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'cash',
        'amount' => 30_000,
        'label' => 'Vide la caisse',
    ])->assertSessionHasNoErrors();

    $session = CashSession::query()->withoutGlobalScopes()->firstOrFail();
    expect(app(CashBalanceCalculator::class)->expected($session)->amount)->toBe(0);

    $this->actingAs($manager);
    $this->post("/mouvements/{$inflow->uuid}/contre-passation")
        ->assertSessionHasErrors(['amount']);

    expect($inflow->fresh()->status)->toBe(MovementStatus::Posted);
});

it('refuse une contre-passation qui dépasserait le plafond (R-MOV-10)', function () {
    [$cashier, $company, $register] = cashierWithOpenSession(40_000);
    $register->forceFill(['cash_ceiling' => 45_000])->save();
    $manager = CompanyFactory::addMember($company, Role::Manager);

    $this->actingAs($cashier);
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'cash',
        'amount' => 10_000,
        'label' => 'Sortie à annuler',
    ])->assertSessionHasNoErrors();

    // Solde = 30 000. Contre-passer l'outflow ré-ajoute 10 000 → 40 000 OK...
    // Remplir jusqu'à 45 000 puis tenter reverse de l'outflow → 55 000 > plafond.
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 15_000,
        'label' => 'Remplissage',
    ])->assertSessionHasNoErrors();

    $outflow = CashMovement::query()->withoutGlobalScopes()
        ->where('type', MovementType::Outflow)
        ->firstOrFail();

    $session = CashSession::query()->withoutGlobalScopes()->firstOrFail();
    expect(app(CashBalanceCalculator::class)->expected($session)->amount)->toBe(45_000);

    $this->actingAs($manager);
    $this->post("/mouvements/{$outflow->uuid}/contre-passation")
        ->assertSessionHasErrors(['amount']);
});

it('autorise la contre-passation Mobile Money après fermeture de session', function () {
    [$cashier, $company, $register, $session] = cashierWithOpenSession(30_000);
    $manager = CompanyFactory::addMember($company, Role::Manager);

    $this->actingAs($cashier);
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'mobile_money',
        'amount' => 5_000,
        'label' => 'Wave à annuler',
    ])->assertSessionHasNoErrors();

    $movement = CashMovement::query()->withoutGlobalScopes()->firstOrFail();

    $session->forceFill([
        'status' => CashSessionStatus::Closed,
        'closed_by' => $cashier->id,
        'closed_at' => now(),
        'closing_expected_amount' => 30_000,
        'closing_counted_amount' => 30_000,
        'closing_difference' => 0,
    ])->save();

    $this->actingAs($manager);
    $this->post("/mouvements/{$movement->uuid}/contre-passation", [
        'note' => 'Erreur Wave',
    ])->assertSessionHasNoErrors();

    expect($movement->fresh()->status)->toBe(MovementStatus::Reversed);
});

it('refuse Mobile Money sur une caisse inactive (R-CAI-03)', function () {
    [$cashier, , $register] = cashierWithOpenSession();
    $register->forceFill(['is_active' => false])->save();

    $this->actingAs($cashier);
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'mobile_money',
        'amount' => 1_000,
        'label' => 'Wave sur caisse inactive',
    ])->assertSessionHasErrors(['register']);
});

it('réactive une catégorie via mise à jour is_active', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $this->actingAs($owner);

    $this->post('/categories-mouvements', [
        'code' => 'ACHATS',
        'name' => 'Achats',
        'direction' => 'outflow',
        'is_active' => false,
    ])->assertSessionHasNoErrors();

    $category = MovementCategory::query()->withoutGlobalScopes()->firstOrFail();
    expect($category->is_active)->toBeFalse();

    $this->put("/categories-mouvements/{$category->uuid}", [
        'code' => 'ACHATS',
        'name' => 'Achats',
        'direction' => 'outflow',
        'is_active' => true,
    ])->assertSessionHasNoErrors();

    expect($category->fresh()->is_active)->toBeTrue();
});

it('refuse la contre-passation de transfert si le caissier n\'a pas accès à la caisse sibling', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $from = CashRegister::factory()->forCompany($company)->create(['code' => 'AUTH-A']);
    $to = CashRegister::factory()->forCompany($company)->create(['code' => 'AUTH-B']);
    $from->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    CashSession::factory()->forRegister($from, $owner)->create(['opening_amount' => 100_000]);
    CashSession::factory()->forRegister($to, $owner)->create(['opening_amount' => 10_000]);

    $this->actingAs($owner);
    $this->post('/mouvements/transfert', [
        'from_register_uuid' => $from->uuid,
        'to_register_uuid' => $to->uuid,
        'amount' => 15_000,
    ])->assertSessionHasNoErrors();

    $outLeg = CashMovement::query()->withoutGlobalScopes()
        ->where('cash_register_id', $from->id)
        ->where('type', MovementType::Outflow)
        ->firstOrFail();

    $this->actingAs($cashier);
    $this->post("/mouvements/{$outLeg->uuid}/contre-passation")
        ->assertForbidden();

    expect($outLeg->fresh()->status)->toBe(MovementStatus::Posted);
});

it('répare un transfert half-reversed en contre-passant la jambe restante', function () {
    $company = Company::factory()->create();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $manager = CompanyFactory::addMember($company, Role::Manager);
    $from = CashRegister::factory()->forCompany($company)->create(['code' => 'HALF-A']);
    $to = CashRegister::factory()->forCompany($company)->create(['code' => 'HALF-B']);
    $fromSession = CashSession::factory()->forRegister($from, $owner)->create(['opening_amount' => 80_000]);
    $toSession = CashSession::factory()->forRegister($to, $owner)->create(['opening_amount' => 20_000]);

    $this->actingAs($owner);
    $this->post('/mouvements/transfert', [
        'from_register_uuid' => $from->uuid,
        'to_register_uuid' => $to->uuid,
        'amount' => 10_000,
    ])->assertSessionHasNoErrors();

    $outLeg = CashMovement::query()->withoutGlobalScopes()
        ->where('cash_register_id', $from->id)
        ->where('type', MovementType::Outflow)
        ->firstOrFail();
    $inLeg = CashMovement::query()->withoutGlobalScopes()
        ->where('cash_register_id', $to->id)
        ->where('type', MovementType::Inflow)
        ->firstOrFail();

    // Simule un reverse unitaire legacy : seule la jambe out a été contre-passée.
    $legacyReversal = CashMovement::factory()->create([
        'company_id' => $company->id,
        'cash_register_id' => $from->id,
        'cash_session_id' => $fromSession->id,
        'type' => MovementType::Inflow,
        'payment_method' => PaymentMethod::Cash,
        'currency' => $from->currency,
        'amount' => 10_000,
        'label' => 'Contre-passation legacy '.$outLeg->number,
        'status' => MovementStatus::Posted,
        'transfer_id' => $outLeg->transfer_id,
        'reverses_id' => $outLeg->id,
        'recorded_by' => $owner->id,
        'recorded_at' => now(),
        'sequence' => 99,
        'number' => 'LEGACY-REV-1',
    ]);
    $outLeg->forceFill([
        'status' => MovementStatus::Reversed,
        'reversed_by_id' => $legacyReversal->id,
    ])->save();

    $this->actingAs($manager);
    $this->post("/mouvements/{$inLeg->uuid}/contre-passation", [
        'note' => 'Réparation half-reversed',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($inLeg->fresh()->status)->toBe(MovementStatus::Reversed)
        ->and(app(CashBalanceCalculator::class)->expected($toSession->fresh())->amount)->toBe(20_000);
});
