<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Role;
use Illuminate\Support\Facades\Hash;

it('modifie le profil et le mot de passe', function () {
    [$user] = actingAsMember(Role::Cashier);

    $this->get('/profil')->assertOk();
    $this->patch('/profil', ['name' => 'Nouveau Nom', 'email' => 'Nouveau@Exemple.ci'])->assertSessionHasNoErrors();
    expect($user->refresh()->email)->toBe('nouveau@exemple.ci');

    $this->put('/profil/mot-de-passe', ['current_password' => 'faux', 'password' => 'Autre2026x', 'password_confirmation' => 'Autre2026x'])
        ->assertSessionHasErrors(['current_password' => 'Le mot de passe est incorrect.']);

    $this->put('/profil/mot-de-passe', ['current_password' => 'password', 'password' => 'Autre2026x', 'password_confirmation' => 'Autre2026x'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('Autre2026x', $user->refresh()->password))->toBeTrue();
});
