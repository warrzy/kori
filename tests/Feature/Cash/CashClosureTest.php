<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Services\CashBalanceCalculator;
use App\Modules\Cash\Services\ClosureSummary;
use App\Modules\CashMovements\Enums\MovementType;
use App\Modules\CashMovements\Enums\PaymentMethod;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\Currency;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: User, 1: Company, 2: CashRegister, 3: CashSession}
 */
function closureCashierSession(int $opening = 50_000, Currency $currency = Currency::XOF): array
{
    $company = Company::factory()->create(['currency' => $currency]);
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $cashier->forceFill(['current_company_id' => $company->id])->save();
    $register = CashRegister::factory()->forCompany($company)->create([
        'code' => 'CAISSE-01',
        'currency' => $currency,
    ]);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    $session = CashSession::factory()->forRegister($register, $cashier)->create([
        'opening_amount' => $opening,
        'currency' => $currency,
    ]);
    test()->actingAs($cashier);

    return [$cashier, $company, $register, $session];
}

it('[SC-03-01] A — clôture avec entrées/sorties, écart, report et exports (R-CLO-01…05)', function () {
    [$cashier, $company, $register, $session] = closureCashierSession(50_000);
    $accountant = CompanyFactory::addMember($company, Role::Accountant);

    // Entrée + sortie espèces + MoMo (hors solde espèces).
    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'cash',
        'amount' => 20_000,
        'label' => 'Vente comptoir',
    ])->assertSessionHasNoErrors();

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'outflow',
        'payment_method' => 'cash',
        'amount' => 5_000,
        'label' => 'Petite caisse',
    ])->assertSessionHasNoErrors();

    $this->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => 'inflow',
        'payment_method' => 'mobile_money',
        'amount' => 8_000,
        'label' => 'Paiement Wave',
    ])->assertSessionHasNoErrors();

    $session->refresh();
    $expected = app(CashBalanceCalculator::class)->expected($session);
    expect($expected->amount)->toBe(65_000); // 50k + 20k − 5k (MoMo exclu)

    $summary = app(ClosureSummary::class)->for($session);
    expect($summary['cash_inflows']->amount)->toBe(20_000)
        ->and($summary['cash_outflows']->amount)->toBe(5_000)
        ->and($summary['float_carry']->amount)->toBe(65_000)
        ->and(collect($summary['payment_methods'])->pluck('method')->all())
        ->toContain('cash', 'mobile_money');

    // Rapport X (session ouverte) — PDF / Excel.
    $this->actingAs($accountant);
    $this->get("/sessions/{$session->uuid}/rapport.pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    $this->get("/sessions/{$session->uuid}/rapport.xls")
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.ms-excel')
        ->assertSee('FCFA', false)
        ->assertDontSee('>50000</Data>', false);

    // Clôture avec écart sans justification → refus (R-CLO-02 / R-SES-05).
    $this->actingAs($cashier);
    $this->get("/sessions/{$session->uuid}/cloture")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Close')
        ->where('expected.amount', 65_000)
        ->where('closure.cash_inflows.amount', 20_000)
        ->where('closure.cash_outflows.amount', 5_000)
        ->has('closure.payment_methods', 2));

    $this->post("/sessions/{$session->uuid}/cloture", ['amount' => 64_500])
        ->assertSessionHasErrors('note');

    $this->post("/sessions/{$session->uuid}/cloture", [
        'denominations' => ['note_10000' => 6, 'note_5000' => 0, 'note_2000' => 2, 'coin_500' => 1],
        'note' => 'Manque de 500 FCFA en caisse',
    ])->assertSessionHasNoErrors()->assertRedirect("/sessions/{$session->uuid}");

    // 6×10000 + 2×2000 + 1×500 = 64 500
    $session->refresh();
    expect($session->status)->toBe(CashSessionStatus::Closed)
        ->and($session->closing_expected_amount)->toBe(65_000)
        ->and($session->closing_counted_amount)->toBe(64_500)
        ->and($session->closing_difference)->toBe(-500)
        ->and($session->closing_note)->toBe('Manque de 500 FCFA en caisse');

    expect(AuditLog::query()->withoutGlobalScopes()->where('action', 'cash_session.closed')->exists())->toBeTrue();

    // Rapport Z + validation séparée.
    $this->actingAs($accountant);
    $this->get("/sessions/{$session->uuid}")->assertInertia(fn (Assert $page) => $page
        ->where('closure.float_carry.amount', 64_500)
        ->where('can.validate', true));

    $this->get("/sessions/{$session->uuid}/rapport.pdf")->assertOk();
    $this->get("/sessions/{$session->uuid}/rapport.xls")->assertOk()
        ->assertSee('Report du fonds', false)
        ->assertSee('FCFA', false);

    $this->post("/sessions/{$session->uuid}/validation", ['note' => 'Écart accepté'])
        ->assertSessionHasNoErrors();
    expect($session->refresh()->status)->toBe(CashSessionStatus::Validated);

    // Report du fonds = référence d'ouverture suivante (R-CLO-05).
    $this->actingAs($cashier);
    $this->get("/caisses/{$register->uuid}/ouverture")->assertInertia(fn (Assert $page) => $page
        ->where('referenceAmount.amount', 64_500));

    $this->post("/caisses/{$register->uuid}/sessions", [
        'amount' => 64_500,
    ])->assertSessionHasNoErrors();

    $next = CashSession::query()->withoutGlobalScopes()
        ->where('cash_register_id', $register->id)
        ->orderByDesc('sequence')
        ->firstOrFail();
    expect($next->sequence)->toBe(2)
        ->and($next->opening_reference_amount)->toBe(64_500)
        ->and($next->opening_difference)->toBe(0);
});

it('[SC-03-01] billetage multi-devise XAF à la clôture (R-SES-11, R-CLO-02)', function () {
    [, , $register, $session] = closureCashierSession(10_000, Currency::XAF);

    $this->post("/sessions/{$session->uuid}/cloture", [
        'denominations' => ['note_5000' => 1, 'note_2000' => 2, 'coin_500' => 2],
    ])->assertSessionHasNoErrors();

    // 5000 + 4000 + 1000 = 10 000
    expect($session->refresh()->closing_counted_amount)->toBe(10_000)
        ->and($session->closing_difference)->toBe(0)
        ->and($session->currency)->toBe(Currency::XAF);
});

it('refuse l\'export PDF/Excel sans permission reports.export', function () {
    [, , , $session] = closureCashierSession();

    // Caissier : pas ReportsExport
    $this->get("/sessions/{$session->uuid}/rapport.pdf")->assertForbidden();
    $this->get("/sessions/{$session->uuid}/rapport.xls")->assertForbidden();
});

it('détaille les flux espèces via ClosureSummary (R-CLO-01)', function () {
    [$cashier, $company, , $session] = closureCashierSession(30_000);

    inCompany($company, function () use ($cashier, $session): void {
        CashMovement::factory()->forSession($session, $cashier)->create([
            'sequence' => 1,
            'type' => MovementType::Inflow,
            'payment_method' => PaymentMethod::Cash,
            'amount' => 12_000,
            'label' => 'Entrée',
            'number' => 'E-CLO-00001',
        ]);
        CashMovement::factory()->forSession($session, $cashier)->create([
            'sequence' => 2,
            'type' => MovementType::Outflow,
            'payment_method' => PaymentMethod::Cash,
            'amount' => 4_000,
            'label' => 'Sortie',
            'number' => 'S-CLO-00001',
        ]);
    });

    $summary = inCompany($company, fn () => app(ClosureSummary::class)->for($session->fresh()));
    expect($summary['opening']->amount)->toBe(30_000)
        ->and($summary['cash_inflows']->amount)->toBe(12_000)
        ->and($summary['cash_outflows']->amount)->toBe(4_000)
        ->and($summary['expected']->amount)->toBe(38_000);

    $keys = collect($summary['breakdown'])->pluck('key')->all();
    expect($keys)->toContain('opening', 'movements_in', 'movements_out');
});
