<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Sales\Actions\SaveSaleDraft;
use App\Modules\Sales\Enums\SaleStatus;
use App\Modules\Sales\Models\Sale;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Validation\ValidationException;

/**
 * @return array{0: User, 1: Company, 2: CashRegister, 3: CashSession}
 */
function saleFixture(int $opening = 50_000): array
{
    $company = Company::factory()->create();
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $cashier->forceFill(['current_company_id' => $company->id])->save();
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'VTE-CAISSE']);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    $session = inCompany($company, fn () => CashSession::factory()->forRegister($register, $cashier)->create(['opening_amount' => $opening]));

    return [$cashier, $company, $register, $session];
}

it('[SC-SAL-01] crée un brouillon de vente avec lignes (R-SAL-01)', function () {
    [$user] = saleFixture();
    test()->actingAs($user);

    test()->post('/ventes', [
        'customer_label' => 'Amadou Diallo',
        'lines' => [
            ['label' => 'Pain', 'quantity' => 2, 'unit_price' => 500],
            ['label' => 'Eau', 'quantity' => 1, 'unit_price' => 300],
        ],
    ])->assertRedirect();

    $sale = Sale::query()->firstOrFail();
    expect($sale->status)->toBe(SaleStatus::Draft)
        ->and($sale->total_amount)->toBe(1_300)
        ->and($sale->lines)->toHaveCount(2)
        ->and($sale->number)->toBeNull();
});

it('[SC-SAL-02] finalise une vente espèces avec numérotation et mouvement (R-SAL-03, R-SAL-05)', function () {
    [$user, $company, $register] = saleFixture();
    test()->actingAs($user);

    test()->post('/ventes', [
        'lines' => [
            ['label' => 'Service', 'quantity' => 1, 'unit_price' => 2_500],
        ],
    ])->assertRedirect();

    $sale = Sale::query()->firstOrFail();

    test()->post('/ventes/'.$sale->uuid.'/finalisation', [
        'payment_method' => 'cash',
        'register_uuid' => $register->uuid,
    ])->assertRedirect(route('sales.invoices.show', $sale));

    $sale->refresh();
    expect($sale->status)->toBe(SaleStatus::Finalized)
        ->and($sale->number)->toStartWith('VTE-')
        ->and($sale->cash_movement_id)->not->toBeNull();

    $movement = CashMovement::query()->findOrFail($sale->cash_movement_id);
    expect($movement->amount)->toBe(2_500)
        ->and($movement->company_id)->toBe($company->id);
});

it('[SC-SAL-03] refuse de modifier une vente finalisée (R-SAL-04)', function () {
    [$user, , $register] = saleFixture();
    test()->actingAs($user);

    test()->post('/ventes', [
        'lines' => [['label' => 'Article', 'quantity' => 1, 'unit_price' => 1_000]],
    ]);
    $sale = Sale::query()->firstOrFail();
    test()->post('/ventes/'.$sale->uuid.'/finalisation', [
        'payment_method' => 'cash',
        'register_uuid' => $register->uuid,
    ])->assertRedirect();

    test()->put('/ventes/'.$sale->uuid, [
        'lines' => [['label' => 'Hack', 'quantity' => 1, 'unit_price' => 9_999]],
    ])->assertForbidden();
});

it('[SC-SAL-04] attribue des numéros chronologiques distincts (R-SAL-03)', function () {
    [$user, , $register] = saleFixture();
    test()->actingAs($user);

    $numbers = [];
    foreach ([1_000, 2_000] as $amount) {
        test()->post('/ventes', [
            'lines' => [['label' => 'Ligne', 'quantity' => 1, 'unit_price' => $amount]],
        ]);
        $sale = Sale::query()->latest('id')->firstOrFail();
        test()->post('/ventes/'.$sale->uuid.'/finalisation', [
            'payment_method' => 'cash',
            'register_uuid' => $register->uuid,
        ])->assertRedirect();
        $numbers[] = $sale->fresh()->number;
    }

    expect($numbers[0])->not->toBe($numbers[1])
        ->and($numbers[0])->toBeString()
        ->and($numbers[1])->toBeString();
});

it('refuse l\'encaissement espèces sur une caisse non affectée (R-CAI-05)', function () {
    [$cashier, $company] = saleFixture();
    $owner = CompanyFactory::addMember($company, Role::Owner);
    $otherRegister = CashRegister::factory()->forCompany($company)->create(['code' => 'AUTRE']);
    inCompany($company, fn () => CashSession::factory()->forRegister($otherRegister, $owner)->create([
        'opening_amount' => 10_000,
    ]));

    test()->actingAs($cashier);
    test()->post('/ventes', [
        'lines' => [['label' => 'Article', 'quantity' => 1, 'unit_price' => 1_500]],
    ])->assertRedirect();
    $sale = Sale::query()->firstOrFail();

    test()->post('/ventes/'.$sale->uuid.'/finalisation', [
        'payment_method' => 'cash',
        'register_uuid' => $otherRegister->uuid,
    ])->assertSessionHasErrors(['register_uuid']);

    expect($sale->fresh()->status)->toBe(SaleStatus::Draft)
        ->and(CashMovement::query()->count())->toBe(0);
});

it('refuse de réécrire un brouillon après finalisation (R-SAL-04)', function () {
    [$user, , $register] = saleFixture();
    test()->actingAs($user);

    test()->post('/ventes', [
        'lines' => [['label' => 'Article', 'quantity' => 1, 'unit_price' => 800]],
    ]);
    $sale = Sale::query()->firstOrFail();

    test()->post('/ventes/'.$sale->uuid.'/finalisation', [
        'payment_method' => 'cash',
        'register_uuid' => $register->uuid,
    ])->assertRedirect();

    $stale = Sale::query()->findOrFail($sale->id);
    expect($stale->status)->toBe(SaleStatus::Finalized);

    expect(fn () => app(SaveSaleDraft::class)->handle($stale, $user, [
        'lines' => [['label' => 'Hack', 'quantity' => 1, 'unit_price' => 9_999]],
    ]))->toThrow(ValidationException::class);

    expect($sale->fresh()->total_amount)->toBe(800)
        ->and($sale->fresh()->lines)->toHaveCount(1)
        ->and($sale->fresh()->lines->first()->label)->toBe('Article');
});

it('utilise la devise de l\'entreprise pour un nouveau brouillon', function () {
    $company = Company::factory()->inCountry(OhadaCountry::CM)->create();
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $cashier->forceFill(['current_company_id' => $company->id])->save();
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'XAF-01']);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    inCompany($company, fn () => CashSession::factory()->forRegister($register, $cashier)->create([
        'opening_amount' => 20_000,
    ]));

    test()->actingAs($cashier);
    test()->post('/ventes', [
        'lines' => [['label' => 'Café', 'quantity' => 1, 'unit_price' => 500]],
    ])->assertRedirect();

    $sale = Sale::query()->firstOrFail();
    expect($sale->currency->value)->toBe('XAF');
});
