<?php

declare(strict_types=1);

use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;

it('affiche la page de connexion', function () {
    $this->get('/connexion')->assertOk();
});

it('redirige un visiteur non authentifié du tableau de bord vers la connexion', function () {
    $this->get('/tableau-de-bord')->assertRedirect('/connexion');
});

it('sert la landing aux visiteurs sur / et conserve la connexion', function () {
    $this->get('/')->assertOk();
    $this->get('/connexion')->assertOk();
});

it('[SC-01-02] refuse un mauvais mot de passe avec un message en français', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    $this->from('/connexion')->post('/connexion', ['email' => $user->email, 'password' => 'mauvais'])
        ->assertRedirect('/connexion')
        ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte.']);

    $this->assertGuest();
});

it('[SC-01-02] connecte puis déconnecte un utilisateur et journalise la connexion', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Cashier);

    $this->post('/connexion', ['email' => strtoupper($user->email), 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    expect(AuditLog::query()->withoutGlobalScopes()->where('action', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();

    $this->get('/tableau-de-bord')->assertOk();

    $this->post('/deconnexion')->assertRedirect('/connexion');
    $this->assertGuest();
});

it('limite les tentatives de connexion', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    foreach (range(1, 5) as $_) {
        $this->post('/connexion', ['email' => $user->email, 'password' => 'mauvais']);
    }

    $this->post('/connexion', ['email' => $user->email, 'password' => 'mauvais'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Trop de tentatives');
});
