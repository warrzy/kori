<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Messaging\Notifications\ResetPasswordNotification;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Support\Facades\Notification;

it('[SC-01-03] réinitialise le mot de passe via le lien reçu', function () {
    Notification::fake();
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    $this->get('/mot-de-passe-oublie')->assertOk();
    $this->post('/mot-de-passe-oublie', ['email' => $user->email])->assertSessionHas('status');

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->get('/reinitialisation/'.$token.'?email='.urlencode($user->email))->assertOk();

    $this->post('/reinitialisation', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NouveauMdp2026',
        'password_confirmation' => 'NouveauMdp2026',
    ])->assertRedirect('/connexion')->assertSessionHasNoErrors();

    $this->post('/connexion', ['email' => $user->email, 'password' => 'NouveauMdp2026'])->assertRedirect(route('dashboard'));
});

it('ne révèle pas si un compte existe', function () {
    Notification::fake();

    $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@exemple.ci'])
        ->assertSessionHas('status')
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('refuse un jeton invalide', function () {
    $user = User::factory()->create();

    $this->post('/reinitialisation', [
        'token' => 'faux', 'email' => $user->email,
        'password' => 'NouveauMdp2026', 'password_confirmation' => 'NouveauMdp2026',
    ])->assertSessionHasErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré.']);
});

it('ne bloque pas « mot de passe oublié » après des inscriptions depuis la même adresse', function () {
    Notification::fake();
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    foreach (range(1, 8) as $i) {
        $this->post('/inscription', ['name' => '', 'email' => "x{$i}@kori.ci"]); // erreurs de validation, mais comptées
    }

    $this->post('/mot-de-passe-oublie', ['email' => $user->email])->assertSessionHas('status');
});

it('limite les demandes de réinitialisation répétées pour une même adresse', function () {
    Notification::fake();

    foreach (range(1, 3) as $_) {
        $this->post('/mot-de-passe-oublie', ['email' => 'cible@kori.ci'])->assertRedirect();
    }
    $this->post('/mot-de-passe-oublie', ['email' => 'cible@kori.ci'])->assertStatus(429);
    $this->post('/mot-de-passe-oublie', ['email' => 'autre@kori.ci'])->assertRedirect();
});
