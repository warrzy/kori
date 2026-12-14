<?php

declare(strict_types=1);

use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Role;
use Inertia\Testing\AssertableInertia as Assert;

$payload = fn (array $overrides = []) => array_merge([
    'name' => 'Boutique Kori', 'legal_form' => 'SARL', 'country' => 'CI', 'currency' => 'XOF',
    'timezone' => 'Africa/Abidjan', 'rccm' => 'CI-ABJ-2026-B-12345', 'tax_id' => '1234567A',
    'address' => 'Rue du Commerce', 'city' => 'Abidjan', 'phone' => '+225 07 00 00 00 00', 'email' => 'contact@kori.ci',
], $overrides);

it('[SC-01-04] permet au propriétaire de modifier les paramètres', function () use ($payload) {
    [, $company] = actingAsMember(Role::Owner);

    $this->get('/parametres/entreprise')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Company/Settings')
        ->where('currencyLocked', false));

    $this->put('/parametres/entreprise', $payload())->assertSessionHasNoErrors();

    expect($company->refresh())
        ->rccm->toBe('CI-ABJ-2026-B-12345')
        ->tax_id->toBe('1234567A')
        ->legal_form->toBe('SARL');
});

it('[SC-01-04] interdit les paramètres à un caissier, un gestionnaire ou un comptable', function (Role $role) use ($payload) {
    actingAsMember($role);

    $this->get('/parametres/entreprise')->assertForbidden();
    $this->put('/parametres/entreprise', $payload())->assertForbidden();
})->with([Role::Cashier, Role::Manager, Role::Accountant]);

it('[SC-01-04] verrouille la devise dès qu\'une session existe (R-ENT-04)', function () use ($payload) {
    [$user, $company] = actingAsMember(Role::Owner);
    $register = CashRegister::factory()->forCompany($company)->create();

    // Sans session : la devise peut changer et les caisses suivent.
    $this->put('/parametres/entreprise', $payload(['currency' => 'XAF']))->assertSessionHasNoErrors();
    expect($register->refresh()->currency->value)->toBe('XAF');

    CashSession::factory()->forRegister($register->refresh(), $user)->create();

    $this->put('/parametres/entreprise', $payload(['currency' => 'XOF']))
        ->assertSessionHasErrors(['currency' => 'La devise ne peut plus être modifiée : des sessions de caisse existent déjà.']);
    expect($company->refresh()->currency->value)->toBe('XAF');
});

it('valide les paramètres de l\'entreprise', function () use ($payload) {
    actingAsMember(Role::Admin);

    $this->put('/parametres/entreprise', $payload(['country' => 'FR', 'email' => 'invalide', 'name' => '']))
        ->assertSessionHasErrors(['country', 'email', 'name']);
});
