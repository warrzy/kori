<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Cash\Models\CashRegister;
use App\Modules\Cash\Models\CashSession;
use App\Modules\Core\Authorization\Role;
use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Notifications\SiteLeadReceivedNotification;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Notifications\CashSessionNotification;
use App\Modules\Messaging\Notifications\InvitationNotification;
use App\Modules\Messaging\Notifications\KoriNotification;
use App\Modules\Messaging\Notifications\ResetPasswordNotification;
use App\Modules\Messaging\Notifications\VerifyEmailNotification;
use App\Modules\Messaging\Notifications\WelcomeNotification;
use App\Modules\Messaging\Services\MailSettings;
use App\Modules\Messaging\Services\NotificationPreferences;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    // CI : array ; Recette Docker : mailpit (sandbox) peut déjà être le défaut.
    expect(config('mail.default'))->toBeIn(['array', 'log', 'mailpit']);
});

it('met les notifications critiques en file d\'attente (R-MSG-01)', function () {
    $ref = new ReflectionClass(WelcomeNotification::class);

    expect(new WelcomeNotification(1, 'Demo'))->toBeInstanceOf(ShouldQueue::class)
        ->and($ref->isSubclassOf(KoriNotification::class))->toBeTrue()
        ->and($ref->getProperty('tries')->getDefaultValue())->toBe(3);
});

it('[SC-01-01] envoie l\'e-mail de bienvenue après inscription via le mailer array', function () {
    $this->post('/inscription', [
        'name' => 'Mariam Traoré',
        'email' => 'mariam@exemple.ci',
        'password' => 'MotDePasse123',
        'password_confirmation' => 'MotDePasse123',
        'company_name' => 'Boutique Mariam',
        'country' => 'CI',
        'terms' => true,
    ])->assertRedirect();

    expectMailSent('mariam@exemple.ci', 'Bienvenue sur KORI CAISSE', 'account.welcome');
});

it('envoie la vérification d\'e-mail avec sujet et destinataire attendus', function () {
    $user = User::factory()->unverified()->create(['email' => 'verify@kori.ci']);

    $user->sendEmailVerificationNotification();

    expectMailSent('verify@kori.ci', 'Confirmez votre adresse e-mail KORI CAISSE', 'account.verify_email');
});

it('envoie la réinitialisation du mot de passe via le mailer array', function () {
    $user = User::factory()->create(['email' => 'reset@kori.ci']);

    $user->notify(new ResetPasswordNotification('jeton-reset-test'));

    expectMailSent($user->email, 'Réinitialisation de votre mot de passe KORI CAISSE', 'account.password_reset');
});

it('envoie l\'invitation collaborateur (R-MSG-05)', function () {
    $company = Company::factory()->create(['name' => 'Société Demo']);
    $user = User::factory()->create(['email' => 'invite@kori.ci']);

    $user->notify(new InvitationNotification(
        companyIdValue: $company->id,
        companyName: $company->name,
        roleLabel: 'Caissier',
        inviterName: 'Awa Koné',
        invitationUuid: (string) Str::uuid(),
        token: 'jeton-invitation-test',
    ));

    expectMailSent('invite@kori.ci', 'Invitation à rejoindre Société Demo sur KORI CAISSE', 'member.invitation');
});

it('envoie les notifications d\'ouverture et de clôture de caisse', function () {
    [$owner, $company] = actingAsMember(Role::Owner);
    $register = CashRegister::factory()->forCompany($company)->create(['name' => 'Caisse principale']);

    $session = inCompany($company, function () use ($register, $owner) {
        $session = CashSession::factory()
            ->forRegister($register, $owner)
            ->closed($owner)
            ->create();

        return CashSession::query()
            ->with(['register', 'opener', 'closer', 'company'])
            ->findOrFail($session->id);
    });

    app(NotificationPreferences::class)->save(null, $company->id, [
        'cash.session_opened' => true,
        'cash.session_closed' => true,
    ]);

    $owner->notify(new CashSessionNotification(CashSessionNotification::OPENED, $session));
    expectMailSent($owner->email, 'Caisse ouverte : '.$session->reference(), 'cash.session_opened');

    $owner->notify(new CashSessionNotification(CashSessionNotification::CLOSED, $session));
    expectMailSent($owner->email, 'Caisse clôturée : '.$session->reference(), 'cash.session_closed');
});

it('notifie une demande de démo depuis le site (bac à sable)', function () {
    $lead = SiteLead::query()->create([
        'type' => LeadType::Demo,
        'name' => 'Koffi N\'Guessan',
        'email' => 'koffi@exemple.ci',
        'phone' => '+225 07 00 00 00 00',
        'company_name' => 'NG SARL',
        'message' => 'Besoin d\'une démo pour trois magasins.',
        'status' => LeadStatus::New,
    ]);

    Notification::route('mail', 'leads@koricaisse.test')
        ->notify(new SiteLeadReceivedNotification($lead));

    expectMailSent('leads@koricaisse.test', 'Nouvelle demande — Demande de démonstration', 'marketing.lead_received');
});

it('dédoublonne un même événement (R-MSG-02)', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    $user->notify(new WelcomeNotification($company->id, $company->name));
    expect(MailLog::query()->where('type', 'account.welcome')->where('status', MailLog::STATUS_SENT)->count())->toBe(1);

    $user->notify(new WelcomeNotification($company->id, $company->name));
    expect(MailLog::query()->where('type', 'account.welcome')->where('status', MailLog::STATUS_SENT)->count())->toBe(1);
});

it('historise un envoi ignoré lorsque la messagerie est désactivée', function () {
    app(MailSettings::class)->save(['enabled' => false, 'sandbox' => true]);

    $user = User::factory()->create(['email' => 'skipped@kori.ci']);
    $user->notify(new VerifyEmailNotification);

    /** @var MailLog|null $log */
    $log = MailLog::query()->where('recipient', 'skipped@kori.ci')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBe(MailLog::STATUS_SKIPPED);

    app(MailSettings::class)->save(['enabled' => true]);
});

it('produit un HTML responsive en français pour chaque gabarit transactionnel clé', function (callable $factory, string $subjectNeedle) {
    /** @var User $user */
    $user = User::factory()->create();
    /** @var KoriNotification $notification */
    $notification = $factory();

    $html = $notification->toMail($user)->render();

    expect($html)
        ->toContain('<html lang="fr">')
        ->toContain('viewport')
        ->toContain($subjectNeedle)
        ->toContain('KORI CAISSE');
})->with([
    'bienvenue' => [fn () => new WelcomeNotification(1, 'Demo SARL'), 'Bienvenue sur KORI CAISSE'],
    'vérification' => [fn () => new VerifyEmailNotification, 'Confirmez votre adresse'],
    'réinitialisation' => [fn () => new ResetPasswordNotification('tok'), 'Réinitialisation du mot de passe'],
    'invitation' => [function () {
        $company = Company::factory()->create();

        return new InvitationNotification($company->id, $company->name, 'Caissier', 'Admin', (string) Str::uuid(), 't');
    }, 'Vous êtes invité'],
    'démo site' => [function () {
        return new SiteLeadReceivedNotification(SiteLead::query()->create([
            'type' => LeadType::Demo,
            'name' => 'Test',
            'email' => 't@exemple.ci',
            'status' => LeadStatus::New,
        ]));
    }, 'Demande de démonstration'],
    'ouverture caisse' => [function () {
        [$owner, $company] = actingAsMember(Role::Owner);
        $register = CashRegister::factory()->forCompany($company)->create();

        return inCompany($company, function () use ($register, $owner) {
            $session = CashSession::factory()->forRegister($register, $owner)->create();
            $session = CashSession::query()->with(['register', 'opener', 'company'])->findOrFail($session->id);

            return new CashSessionNotification(CashSessionNotification::OPENED, $session);
        });
    }, 'Ouverture de caisse'],
    'clôture caisse' => [function () {
        [$owner, $company] = actingAsMember(Role::Owner);
        $register = CashRegister::factory()->forCompany($company)->create();

        return inCompany($company, function () use ($register, $owner) {
            $session = CashSession::factory()->forRegister($register, $owner)->closed($owner)->create();
            $session = CashSession::query()->with(['register', 'opener', 'closer', 'company'])->findOrFail($session->id);

            return new CashSessionNotification(CashSessionNotification::CLOSED, $session);
        });
    }, 'Clôture de caisse'],
]);
