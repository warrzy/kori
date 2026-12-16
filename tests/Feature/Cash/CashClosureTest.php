<?php

declare(strict_types=1);

use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Services\SessionClosureTotals;
use App\Modules\Core\Authorization\Role;
use App\Modules\Hardware\Services\SessionReport;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * LOT 03 — clôture et rapprochement espèces (R-CLO-xx).
 */
function closureCashierWithSession(int $opening = 100_000): array
{
    $company = Company::factory()->create();
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-03']);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    $session = CashSession::factory()->forRegister($register, $cashier)->create([
        'opening_amount' => $opening,
    ]);
    test()->actingAs($cashier);

    return [$cashier, $company, $register, $session];
}

function postCashMovement(CashRegister $register, string $type, int $amount, string $label = 'Mouvement test'): void
{
    test()->post('/mouvements', [
        'register_uuid' => $register->uuid,
        'type' => $type,
        'payment_method' => 'cash',
        'amount' => $amount,
        'label' => $label,
    ])->assertSessionHasNoErrors();
}

it('[SC-03-01] A — clôture une journée avec solde théorique 170k et écart −500 (R-CLO-01 à R-CLO-04)', function () {
    [$cashier, , $register, $session] = closureCashierWithSession(100_000);

    postCashMovement($register, 'inflow', 80_000, 'Ventes du matin');
    postCashMovement($register, 'outflow', 10_000, 'Achat fournitures');

    $totals = app(SessionClosureTotals::class)->forSession($session->fresh());
    expect($totals['cash_inflows']->amount)->toBe(80_000)
        ->and($totals['cash_outflows']->amount)->toBe(10_000)
        ->and($totals['theoretical']->amount)->toBe(170_000);

    $this->get("/sessions/{$session->uuid}/cloture")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Close')
        ->where('expected.amount', 170_000)
        ->where('closureTotals.cashInflows.amount', 80_000)
        ->where('closureTotals.cashOutflows.amount', 10_000));

    $this->post("/sessions/{$session->uuid}/cloture", ['amount' => 169_500])
        ->assertSessionHasErrors('note');

    $this->post("/sessions/{$session->uuid}/cloture", [
        'amount' => 169_500,
        'note' => 'Billet 500 F manquant en caisse',
    ])->assertSessionHasNoErrors()->assertRedirect("/sessions/{$session->uuid}");

    $session->refresh();
    expect($session->status)->toBe(CashSessionStatus::Closed)
        ->and($session->closing_expected_amount)->toBe(170_000)
        ->and($session->closing_counted_amount)->toBe(169_500)
        ->and($session->closing_difference)->toBe(-500)
        ->and($session->closing_note)->toBe('Billet 500 F manquant en caisse')
        ->and($session->closed_by)->toBe($cashier->id);

    expect(CashMovement::query()->withoutGlobalScopes()->where('cash_session_id', $session->id)->count())->toBe(2);
});

it('[SC-03-02] B — rapports X et Z reflètent le rapprochement (R-CLO-06, R-POS-08)', function () {
    [, $company, $register, $session] = closureCashierWithSession(100_000);
    postCashMovement($register, 'inflow', 20_000);

    $reports = app(SessionReport::class);

    $ticketX = $reports->ticket($session->fresh(), $company, 'x');
    expect($ticketX->title)->toBe('Rapport X - Intermédiaire')
        ->and(collect($ticketX->totals)->firstWhere(0, 'Solde théorique')[1])->toContain('120');

    $this->post('/sessions/'.$session->uuid.'/cloture', ['amount' => 119_000, 'note' => 'Petit écart compté'])->assertSessionHasNoErrors();

    $closed = $session->fresh();
    $ticketZ = $reports->ticket($closed, $company, 'z');
    expect($ticketZ->title)->toBe('Rapport Z - Clôture')
        ->and(collect($ticketZ->totals)->firstWhere(0, 'Solde théorique')[1])->toContain('120')
        ->and(collect($ticketZ->totals)->firstWhere(0, 'Montant compté')[1])->toContain('119')
        ->and(collect($ticketZ->totals)->firstWhere(0, 'Écart')[1])->toContain('-');
});

it('[SC-03-03] C — une session d\'une autre entreprise est introuvable à la clôture (R-ENT-02)', function () {
    [, , , $session] = closureCashierWithSession(50_000);

    [$userA] = actingAsMember(Role::Owner);

    $this->actingAs($userA)
        ->get("/sessions/{$session->uuid}/cloture")
        ->assertNotFound();

    $this->actingAs($userA)
        ->post("/sessions/{$session->uuid}/cloture", ['amount' => 50_000])
        ->assertNotFound();

    expect($session->refresh()->isOpen())->toBeTrue();
});
