<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\Currency;
use App\Modules\Tenancy\Models\Company;
use Inertia\Testing\AssertableInertia as Assert;

it('affiche le formulaire d\'inscription avec les pays OHADA', function () {
    $this->get('/inscription')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Register')
        ->has('countries', 17));
});

it('[SC-01-01] inscrit un utilisateur et crée son entreprise (R-ENT-05)', function () {
    $response = $this->post('/inscription', [
        'name' => 'Awa Koné',
        'email' => 'Awa@Exemple.CI',
        'password' => 'MotDePasse123',
        'password_confirmation' => 'MotDePasse123',
        'company_name' => 'Boutique Awa',
        'country' => 'CI',
        'terms' => true,
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'awa@exemple.ci')->firstOrFail();
    $company = Company::query()->where('name', 'Boutique Awa')->firstOrFail();

    expect($company->currency)->toBe(Currency::XOF)
        ->and($user->current_company_id)->toBe($company->id)
        ->and($user->activeMembershipFor($company)?->role)->toBe(Role::Owner);

    expect(AuditLog::query()->withoutGlobalScopes()->where('action', 'company.registered')->where('company_id', $company->id)->exists())->toBeTrue();
});

it('déduit la devise XAF pour le Cameroun (R-ENT-03)', function () {
    $this->post('/inscription', [
        'name' => 'Paul Mbarga', 'email' => 'paul@exemple.cm',
        'password' => 'MotDePasse123', 'password_confirmation' => 'MotDePasse123',
        'company_name' => 'Mbarga SARL', 'country' => 'CM', 'terms' => true,
    ])->assertRedirect();

    expect(Company::query()->where('name', 'Mbarga SARL')->value('currency'))->toBe(Currency::XAF);
});

it('valide l\'inscription avec des messages en français (R-GEN-01)', function () {
    User::factory()->create(['email' => 'pris@exemple.ci']);

    $this->from('/inscription')->post('/inscription', [
        'name' => '', 'email' => 'pris@exemple.ci', 'password' => 'court', 'password_confirmation' => 'autre',
        'company_name' => '', 'country' => 'FR',
    ])->assertRedirect('/inscription')->assertSessionHasErrors([
        'name' => 'Le champ nom complet est obligatoire.',
        'email' => 'La valeur du champ e-mail est déjà utilisée.',
        'company_name' => 'Le champ raison sociale est obligatoire.',
        'country' => 'La valeur sélectionnée pour pays est invalide.',
        'terms',
        'password',
    ]);

    $this->assertGuest();
});
