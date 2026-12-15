<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Database\Factories\CompanyFactory;
use Inertia\Testing\AssertableInertia as Assert;

function membershipOf(User $user, Company $company): Membership
{
    return Membership::query()->where('user_id', $user->id)->where('company_id', $company->id)->firstOrFail();
}

it('[SC-01-05] ajoute un caissier qui peut ensuite se connecter', function () {
    [, $company] = actingAsMember(Role::Admin);

    $this->get('/membres')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Members/Index')
        ->has('members', 1)
        // Un administrateur ne peut pas proposer le rôle propriétaire (R-ROL-03).
        ->where('roles', fn ($roles) => ! collect($roles)->contains('value', 'owner')));

    $this->post('/membres', [
        'name' => 'Fatou Diallo', 'email' => 'fatou@kori.ci', 'role' => 'cashier', 'password' => 'Provisoire2026',
    ])->assertSessionHasNoErrors();

    $fatou = User::query()->where('email', 'fatou@kori.ci')->firstOrFail();
    expect(membershipOf($fatou, $company)->role)->toBe(Role::Cashier);

    auth()->logout();
    $this->post('/connexion', ['email' => 'fatou@kori.ci', 'password' => 'Provisoire2026'])->assertRedirect(route('dashboard'));
});

it('[SC-01-05] rattache un compte existant sans changer son mot de passe', function () {
    [, $company] = actingAsMember(Role::Owner);
    $existing = User::factory()->create(['email' => 'deja@kori.ci']);
    $hash = $existing->password;

    $this->post('/membres', ['name' => 'Xavier Dupont', 'email' => 'deja@kori.ci', 'role' => 'accountant'])->assertSessionHasNoErrors();

    expect(membershipOf($existing, $company)->role)->toBe(Role::Accountant)
        ->and($existing->refresh()->password)->toBe($hash);

    $this->post('/membres', ['name' => 'Xavier Dupont', 'email' => 'deja@kori.ci', 'role' => 'cashier'])
        ->assertSessionHasErrors(['email' => 'Cette personne est déjà membre de l\'entreprise.']);
});

it('[SC-01-05] change le rôle d\'un membre', function () {
    [, $company] = actingAsMember(Role::Admin);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $membership = membershipOf($cashier, $company);

    $this->patch("/membres/{$membership->uuid}/role", ['role' => 'manager'])->assertSessionHasNoErrors();
    expect($membership->refresh()->role)->toBe(Role::Manager);
});

it('[SC-01-05] réserve le rôle propriétaire aux propriétaires (R-ROL-03)', function () {
    [, $company] = actingAsMember(Role::Admin);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);
    $owner = CompanyFactory::addMember($company, Role::Owner);

    $this->patch('/membres/'.membershipOf($cashier, $company)->uuid.'/role', ['role' => 'owner'])
        ->assertSessionHasErrors(['role' => 'Seul un propriétaire peut attribuer le rôle propriétaire.']);
    $this->patch('/membres/'.membershipOf($owner, $company)->uuid.'/role', ['role' => 'cashier'])
        ->assertSessionHasErrors('role');
    $this->post('/membres', ['name' => 'Yves Koffi', 'email' => 'y@kori.ci', 'role' => 'owner', 'password' => 'Provisoire2026'])
        ->assertSessionHasErrors('role');
});

it('[SC-01-05] conserve au moins un propriétaire actif (R-ROL-04)', function () {
    [$owner, $company] = actingAsMember(Role::Owner);
    $other = CompanyFactory::addMember($company, Role::Owner);

    // Deux propriétaires : l'un peut rétrograder l'autre.
    $this->patch('/membres/'.membershipOf($other, $company)->uuid.'/role', ['role' => 'admin'])->assertSessionHasNoErrors();

    // L'ex-propriétaire, devenu admin, ne peut pas toucher au dernier propriétaire.
    $this->actingAs($other);
    $this->patch('/membres/'.membershipOf($owner, $company)->uuid.'/role', ['role' => 'manager'])->assertSessionHasErrors('role');
});

it('[SC-01-05] interdit de modifier son propre rôle (R-ROL-05)', function () {
    [$owner, $company] = actingAsMember(Role::Owner);

    $this->patch('/membres/'.membershipOf($owner, $company)->uuid.'/role', ['role' => 'cashier'])
        ->assertSessionHasErrors(['member' => 'Vous ne pouvez pas modifier votre propre accès.']);
});

it('[SC-01-06] désactive un membre qui perd alors l\'accès (R-ROL-06)', function () {
    [, $company] = actingAsMember(Role::Owner);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);

    $this->patch('/membres/'.membershipOf($cashier, $company)->uuid.'/statut', ['active' => false])->assertSessionHasNoErrors();
    expect(membershipOf($cashier, $company)->is_active)->toBeFalse();

    $this->actingAs($cashier)->get('/tableau-de-bord')
        ->assertRedirect('/connexion')
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('[SC-01-06] interdit de se désactiver soi-même (R-ROL-05)', function () {
    [$owner, $company] = actingAsMember(Role::Owner);

    $this->patch('/membres/'.membershipOf($owner, $company)->uuid.'/statut', ['active' => false])
        ->assertSessionHasErrors('member');
});

it('réserve la gestion des membres aux propriétaires et administrateurs (R-ROL-02)', function () {
    [, $company] = actingAsMember(Role::Manager);
    $cashier = CompanyFactory::addMember($company, Role::Cashier);

    $this->get('/membres')->assertOk();
    $this->post('/membres', ['name' => 'Zoé Bamba', 'email' => 'z@kori.ci', 'role' => 'cashier', 'password' => 'Provisoire2026'])->assertForbidden();
    $this->patch('/membres/'.membershipOf($cashier, $company)->uuid.'/statut', ['active' => false])->assertForbidden();

    actingAsMember(Role::Cashier, $company);
    $this->get('/membres')->assertForbidden();
});
