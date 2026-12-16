<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\Core\Authorization\Role;
use App\Modules\Expenses\Enums\ExpenseRequestStatus;
use App\Modules\Expenses\Models\Document;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Models\ExpenseWorkflowSetting;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: User, 1: Company, 2: CashRegister, 3: CashSession}
 */
function expenseFixture(int $opening = 200_000): array
{
    $company = Company::factory()->create();
    CompanyFactory::addMember($company, Role::Owner);
    $manager = CompanyFactory::addMember($company, Role::Manager);
    $register = CashRegister::factory()->forCompany($company)->create(['code' => 'DEP-CAISSE']);
    $register->cashiers()->attach($manager->id, ['company_id' => $company->id]);
    $session = CashSession::factory()->forRegister($register, $manager)->create(['opening_amount' => $opening]);

    return [$manager, $company, $register, $session];
}

function fakeJustificatif(): UploadedFile
{
    Storage::fake('local');

    return UploadedFile::fake()->create('facture.pdf', 100, 'application/pdf');
}

it('[SC-04-01] crée, joint un justificatif et soumet une demande (R-GED-01, R-GED-03)', function () {
    [$user, $company] = expenseFixture();
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    test()->actingAs($cashier);

    ExpenseWorkflowSetting::forCompany($company);

    $file = fakeJustificatif();

    test()->post('/depenses', [
        'amount' => 5_000,
        'label' => 'Fournitures bureau',
        'attachment' => $file,
    ])->assertRedirect();

    $expense = ExpenseRequest::query()->firstOrFail();
    expect($expense->status)->toBe(ExpenseRequestStatus::Draft)
        ->and($expense->documents)->toHaveCount(1);

    $doc = $expense->documents->first();
    expect($doc)->toBeInstanceOf(Document::class)
        ->and(strlen($doc->content_hash))->toBe(64)
        ->and($doc->verifyIntegrity())->toBeTrue();

    test()->post('/depenses/'.$expense->uuid.'/soumission')
        ->assertRedirect(route('expenses.requests.show', $expense));

    expect($expense->fresh()->status)->toBe(ExpenseRequestStatus::Submitted);
});

it('[SC-04-02] refuse l\'auto-validation puis valide avec un gestionnaire (R-WF-02, R-WF-03)', function () {
    [$manager, $company] = expenseFixture();
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    ExpenseWorkflowSetting::forCompany($company);

    test()->actingAs($cashier);
    test()->post('/depenses', [
        'amount' => 8_000,
        'label' => 'Carburant',
        'attachment' => fakeJustificatif(),
    ]);

    $expense = ExpenseRequest::query()->firstOrFail();
    test()->post('/depenses/'.$expense->uuid.'/soumission')->assertRedirect();

    test()->actingAs($manager);
    test()->post('/depenses/'.$expense->uuid.'/validation')
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($expense->fresh()->status)->toBe(ExpenseRequestStatus::Approved);
});

it('[SC-04-02] bloque l\'auto-validation par le demandeur', function () {
    [$manager, $company] = expenseFixture();
    ExpenseWorkflowSetting::forCompany($company);

    test()->actingAs($manager);
    test()->post('/depenses', [
        'amount' => 8_000,
        'label' => 'Note de frais',
        'attachment' => fakeJustificatif(),
    ]);
    $expense = ExpenseRequest::query()->firstOrFail();
    test()->post('/depenses/'.$expense->uuid.'/soumission');

    test()->post('/depenses/'.$expense->uuid.'/validation')->assertSessionHasErrors(['approver']);
});

it('[SC-04-03] exige deux validations au-delà du seuil 2 (R-WF-01, R-WF-02)', function () {
    [$manager, $company] = expenseFixture();
    $admin = CompanyFactory::addMember($company, Role::Admin);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    ExpenseWorkflowSetting::forCompany($company);

    test()->actingAs($cashier);
    test()->post('/depenses', [
        'amount' => 150_000,
        'label' => 'Achat équipement',
        'attachment' => fakeJustificatif(),
    ]);
    $expense = ExpenseRequest::query()->firstOrFail();
    test()->post('/depenses/'.$expense->uuid.'/soumission');

    test()->actingAs($manager);
    test()->post('/depenses/'.$expense->uuid.'/validation')->assertSessionHasNoErrors();
    expect($expense->fresh()->status)->toBe(ExpenseRequestStatus::PendingSecondApproval);

    test()->actingAs($admin);
    test()->post('/depenses/'.$expense->uuid.'/validation')->assertSessionHasNoErrors();
    expect($expense->fresh()->status)->toBe(ExpenseRequestStatus::Approved);
});

it('[SC-04-04] exécute le décaissement sur session ouverte (R-WF-04, R-MOV-01)', function () {
    [$manager, , $register, $session] = expenseFixture(300_000);
    test()->actingAs($manager);

    test()->post('/depenses', [
        'amount' => 12_000,
        'label' => 'Maintenance',
        'attachment' => fakeJustificatif(),
    ]);
    $expense = ExpenseRequest::query()->firstOrFail();
    test()->post('/depenses/'.$expense->uuid.'/soumission');

    $owner = User::query()->whereHas('memberships', fn ($q) => $q->where('role', Role::Owner))->first();
    test()->actingAs($owner);
    test()->post('/depenses/'.$expense->uuid.'/validation');

    test()->actingAs($manager);
    test()->post('/depenses/'.$expense->uuid.'/decaissement', [
        'register_uuid' => $register->uuid,
    ])->assertSessionHasNoErrors();

    $expense->refresh();
    expect($expense->status)->toBe(ExpenseRequestStatus::Executed)
        ->and($expense->cash_movement_id)->not->toBeNull();

    $movement = CashMovement::query()->find($expense->cash_movement_id);
    expect($movement)->not->toBeNull()
        ->and($movement->cash_session_id)->toBe($session->id)
        ->and($movement->amount)->toBe(12_000);
});

it('[SC-04-01] liste les demandes en interface', function () {
    [$user] = expenseFixture();
    test()->actingAs($user);

    test()->get('/depenses')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Expenses/Requests/Index'));
});
