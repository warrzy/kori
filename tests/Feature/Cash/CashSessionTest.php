<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Actions\OpenCashSession;
use App\Modules\Cash\Actions\ValidateCashSession;
use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Events\CashSessionClosed;
use App\Modules\Cash\Events\CashSessionOpened;
use App\Modules\Cash\Events\CashSessionValidated;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Cash\Providers\CashServiceProvider;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Contracts\CashBalanceProvider;
use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Support\Money;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: User, 1: Company, 2: CashRegister}
 */
function cashierWithRegister(): array
{
    $company = Company::factory()->create();
    CompanyFactory::addMember($company, Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-01']);
    $register->cashiers()->attach($cashier->id, ['company_id' => $company->id]);
    test()->actingAs($cashier);

    return [$cashier, $company, $register];
}

function sessionOf(CashRegister $register): CashSession
{
    return CashSession::query()->withoutGlobalScopes()->where('cash_register_id', $register->id)->orderByDesc('sequence')->firstOrFail();
}

it('[SC-01-10] ouvre une session avec billetage (R-SES-02)', function () {
    Event::fake([CashSessionOpened::class]);
    [$cashier, , $register] = cashierWithRegister();

    $this->get("/caisses/{$register->uuid}/ouverture")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Open')
        ->where('denominations.note_10000', 10000)
        ->where('referenceAmount', null));

    $this->post("/caisses/{$register->uuid}/sessions", [
        'denominations' => ['note_10000' => 2, 'note_5000' => 3, 'coin_500' => 4],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $session = sessionOf($register);
    expect($session->status)->toBe(CashSessionStatus::Open)
        ->and($session->opening_amount)->toBe(37_000)
        ->and($session->opening_denominations)->toBe(['note_10000' => 2, 'note_5000' => 3, 'coin_500' => 4])
        ->and($session->opened_by)->toBe($cashier->id)
        ->and($session->sequence)->toBe(1)
        ->and($session->opening_difference)->toBe(0);

    Event::assertDispatched(CashSessionOpened::class);
    expect(AuditLog::query()->withoutGlobalScopes()->where('action', 'cash_session.opened')->exists())->toBeTrue();
});

it('[SC-01-10] refuse une seconde ouverture de la même caisse (R-SES-01)', function () {
    [, , $register] = cashierWithRegister();

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000])->assertSessionHasNoErrors();
    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000])
        ->assertSessionHasErrors(['register' => 'Une session est déjà ouverte sur cette caisse.']);

    expect(CashSession::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('garantit l\'unicité de la session ouverte au niveau de la base (R-SES-01)', function () {
    [$cashier, , $register] = cashierWithRegister();
    CashSession::factory()->forRegister($register, $cashier)->create(['sequence' => 1]);

    expect(fn () => CashSession::factory()->forRegister($register, $cashier)->create(['sequence' => 2]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('[SC-01-10] est idempotente avec une référence client (R-SES-10)', function () {
    [, , $register] = cashierWithRegister();
    $reference = (string) Str::uuid();

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 5_000, 'client_reference' => $reference])->assertSessionHasNoErrors();
    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 5_000, 'client_reference' => $reference])->assertSessionHasNoErrors();

    expect(CashSession::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('[SC-01-10] refuse l\'ouverture à un caissier non affecté (R-CAI-05)', function () {
    [$cashier, $company] = cashierWithRegister();
    $other = CashRegister::factory()->forCompany($company)->create(['code' => 'CAISSE-02']);

    $this->get("/caisses/{$other->uuid}/ouverture")->assertForbidden();
    $this->post("/caisses/{$other->uuid}/sessions", ['amount' => 1000])->assertForbidden();
});

it('refuse l\'ouverture au comptable (R-ROL-02)', function () {
    [, $company] = actingAsMember(Role::Accountant);
    $register = CashRegister::factory()->forCompany($company)->create();

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 1000])->assertForbidden();
});

it('[SC-01-11] exige la justification d\'un écart d\'ouverture (R-SES-03)', function () {
    [$cashier, $company, $register] = cashierWithRegister();
    $manager = CompanyFactory::addMember($company, Role::Manager);
    CashSession::factory()->forRegister($register, $cashier)->closed($cashier, counted: 36_500, expected: 37_000)->create();

    $this->get("/caisses/{$register->uuid}/ouverture")->assertInertia(fn (Assert $page) => $page
        ->where('referenceAmount.amount', 36_500));

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 40_000])
        ->assertSessionHasErrors(['note' => 'Le fonds compté diffère du montant de la dernière clôture : justifiez l\'écart.']);

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 40_000, 'note' => 'Apport de monnaie par le gérant'])
        ->assertSessionHasNoErrors();

    $session = sessionOf($register);
    expect($session->sequence)->toBe(2)
        ->and($session->opening_reference_amount)->toBe(36_500)
        ->and($session->opening_difference)->toBe(3_500)
        ->and($session->opening_note)->toBe('Apport de monnaie par le gérant');

    // Sans écart, aucune justification n'est demandée.
    $this->actingAs($manager);
    $register2 = CashRegister::factory()->forCompany($company)->create();
    CashSession::factory()->forRegister($register2, $cashier)->closed($cashier, counted: 20_000, expected: 20_000)->create();
    $this->post("/caisses/{$register2->uuid}/sessions", ['amount' => 20_000])->assertSessionHasNoErrors();
});

it('[SC-01-12] clôture une session avec un écart justifié (R-SES-04, R-SES-05)', function () {
    Event::fake([CashSessionClosed::class]);
    [$cashier, , $register] = cashierWithRegister();
    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 37_000]);
    $session = sessionOf($register);

    $this->get("/sessions/{$session->uuid}/cloture")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Close')
        ->where('expected.amount', 37_000));

    $this->post("/sessions/{$session->uuid}/cloture", ['amount' => 36_500])
        ->assertSessionHasErrors('note');
    expect($session->refresh()->status)->toBe(CashSessionStatus::Open);

    $this->post("/sessions/{$session->uuid}/cloture", [
        'denominations' => ['note_10000' => 3, 'note_5000' => 1, 'coin_500' => 3],
        'note' => 'Erreur de rendu monnaie',
    ])->assertSessionHasNoErrors()->assertRedirect("/sessions/{$session->uuid}");

    $session->refresh();
    expect($session->status)->toBe(CashSessionStatus::Closed)
        ->and($session->closing_expected_amount)->toBe(37_000)
        ->and($session->closing_counted_amount)->toBe(36_500)
        ->and($session->closing_difference)->toBe(-500)
        ->and($session->closed_by)->toBe($cashier->id)
        ->and($session->closing_note)->toBe('Erreur de rendu monnaie');

    Event::assertDispatched(CashSessionClosed::class);

    // Une session clôturée ne se clôture pas deux fois (R-SES-09).
    $this->post("/sessions/{$session->uuid}/cloture", ['amount' => 36_500, 'note' => 'Nouvelle tentative'])->assertForbidden();
});

it('[SC-01-12] clôture sans écart sans justification', function () {
    [, , $register] = cashierWithRegister();
    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000]);

    $this->post('/sessions/'.sessionOf($register)->uuid.'/cloture', ['amount' => 10_000])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Session clôturée sans écart.');
});

it('[SC-01-12] intègre les flux des modules au solde théorique (R-SES-04)', function () {
    $this->app->bind('test.flux', fn () => new class implements CashBalanceProvider
    {
        public function key(): string
        {
            return 'test';
        }

        public function label(): string
        {
            return 'Encaissements de test';
        }

        public function netFlow(CashSession $session): Money
        {
            return Money::of(15_000, $session->currency);
        }
    });
    $this->app->tag(['test.flux'], CashServiceProvider::BALANCE_PROVIDERS_TAG);

    [, , $register] = cashierWithRegister();
    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000]);
    $session = sessionOf($register);

    $this->get("/sessions/{$session->uuid}/cloture")->assertInertia(fn (Assert $page) => $page
        ->where('expected.amount', 25_000)
        // ouverture + entrées/sorties mouvements (LOT 03) + provider de test
        ->has('breakdown', 4));

    $this->post("/sessions/{$session->uuid}/cloture", ['amount' => 25_000])->assertSessionHasNoErrors();
    expect($session->refresh()->closing_difference)->toBe(0);
});

it('[SC-01-12] réserve la clôture à l\'ouvreur ou à un responsable (R-SES-06)', function () {
    [$cashier, $company, $register] = cashierWithRegister();
    $colleague = CompanyFactory::addMember($company, Role::Cashier);
    $register->cashiers()->attach($colleague->id, ['company_id' => $company->id]);
    $manager = CompanyFactory::addMember($company, Role::Manager);

    $this->post("/caisses/{$register->uuid}/sessions", ['amount' => 10_000]);
    $session = sessionOf($register);

    $this->actingAs($colleague)->post("/sessions/{$session->uuid}/cloture", ['amount' => 10_000])->assertForbidden();
    $this->actingAs($manager)->post("/sessions/{$session->uuid}/cloture", ['amount' => 10_000])->assertSessionHasNoErrors();
});

it('[SC-01-13] valide une session clôturée et la verrouille (R-SES-07, R-SES-08)', function () {
    Event::fake([CashSessionValidated::class]);
    [$cashier, $company, $register] = cashierWithRegister();
    $accountant = CompanyFactory::addMember($company, Role::Accountant);
    $session = CashSession::factory()->forRegister($register, $cashier)->closed($cashier, 36_500, 37_000)->create();

    $this->actingAs($accountant)->get("/sessions/{$session->uuid}")->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Show')
        ->where('can.validate', true)
        ->where('session.closing_difference.amount', -500));

    $this->post("/sessions/{$session->uuid}/validation", ['note' => 'Écart accepté'])->assertSessionHasNoErrors();

    $session->refresh();
    expect($session->status)->toBe(CashSessionStatus::Validated)
        ->and($session->validated_by)->toBe($accountant->id)
        ->and($session->validation_note)->toBe('Écart accepté');
    Event::assertDispatched(CashSessionValidated::class);

    // Immuable (R-SES-08).
    $this->post("/sessions/{$session->uuid}/validation")->assertForbidden();
    expect(fn () => $session->update(['closing_note' => 'modifié']))->toThrow(LogicException::class);
    expect(fn () => $session->delete())->toThrow(LogicException::class);
});

it('[SC-01-13] interdit l\'auto-validation par la personne qui a clôturé (R-SES-07)', function () {
    [, $company] = actingAsMember(Role::Manager);
    $manager = auth()->user();
    CompanyFactory::addMember($company, Role::Accountant);
    $register = CashRegister::factory()->forCompany($company)->create();
    $session = CashSession::factory()->forRegister($register, $manager)->closed($manager)->create();

    $this->post("/sessions/{$session->uuid}/validation")
        ->assertSessionHasErrors(['session' => 'Vous ne pouvez pas valider une session que vous avez vous-même clôturée.']);
    expect($session->refresh()->status)->toBe(CashSessionStatus::Closed);
});

it('[SC-01-13] autorise l\'auto-validation dans une entreprise à membre unique (R-SES-07)', function () {
    [$owner, $company] = actingAsMember(Role::Owner);
    $register = CashRegister::factory()->forCompany($company)->create();
    $session = CashSession::factory()->forRegister($register, $owner)->closed($owner)->create();

    $this->post("/sessions/{$session->uuid}/validation")->assertSessionHasNoErrors();
    expect($session->refresh()->status)->toBe(CashSessionStatus::Validated);
});

it('[SC-01-13] refuse la validation à un caissier et d\'une session ouverte (R-SES-09)', function () {
    [$cashier, $company, $register] = cashierWithRegister();
    $open = CashSession::factory()->forRegister($register, $cashier)->create();

    $this->post("/sessions/{$open->uuid}/validation")->assertForbidden();

    $this->actingAs(CompanyFactory::addMember($company, Role::Accountant));
    $this->post("/sessions/{$open->uuid}/validation")->assertForbidden();
    expect(fn () => inCompany($company, fn () => app(ValidateCashSession::class)->handle($open, auth()->user())))
        ->toThrow(BusinessRuleViolation::class);
});

it('liste les sessions visibles avec filtres', function () {
    [$cashier, $company, $register] = cashierWithRegister();
    $hidden = CashRegister::factory()->forCompany($company)->create(['code' => 'CACHEE']);
    CashSession::factory()->forRegister($register, $cashier)->closed($cashier)->create();
    CashSession::factory()->forRegister($hidden, $cashier)->create();

    $this->get('/sessions')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cash/Sessions/Index')
        ->has('sessions.data', 1)
        ->where('sessions.data.0.register.code', 'CAISSE-01'));

    $this->get('/sessions?status=open')->assertInertia(fn (Assert $page) => $page->has('sessions.data', 0));
    $this->get('/sessions?status=inconnu')->assertSessionHasErrors('status');
});

it('normalise les justifications vides', function () {
    expect(OpenCashSession::normalizeNote('   '))->toBeNull()
        ->and(OpenCashSession::normalizeNote(' ok '))->toBe('ok');
});
