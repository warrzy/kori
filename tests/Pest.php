<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Platform\Http\Middleware\RequirePlatformSecondFactor;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/**
 * Crée (ou réutilise) une entreprise et un membre avec le rôle donné, puis le connecte.
 *
 * @return array{0: User, 1: Company}
 */
function actingAsMember(Role $role = Role::Owner, ?Company $company = null): array
{
    $company ??= Company::factory()->create();
    $user = CompanyFactory::addMember($company, $role);
    $user->forceFill(['current_company_id' => $company->id])->save();
    test()->actingAs($user);

    return [$user, $company];
}

/**
 * Exécute du code (création de données de test) dans le contexte d'une entreprise.
 *
 * @template T
 *
 * @param  callable(): T  $callback
 * @return T
 */
function inCompany(Company $company, callable $callback): mixed
{
    return app(CurrentCompany::class)->runAs($company, $callback);
}

/**
 * Connecte un utilisateur Super Admin avec une session 2FA plateforme valide.
 */
function actingAsPlatformAdmin(?User $user = null): User
{
    if ($user === null) {
        [$user] = actingAsMember();
    }

    $user->forceFill([
        'is_platform_admin' => true,
        'email_verified_at' => now(),
        'two_factor_secret' => 'totp-secret-for-tests-only',
        'two_factor_confirmed_at' => now(),
    ])->save();

    test()->actingAs($user)->withSession([
        RequirePlatformSecondFactor::SESSION_2FA => time(),
        RequirePlatformSecondFactor::SESSION_CONFIRMED => time(),
    ]);

    return $user;
}

/**
 * Vérifie qu'un e-mail transactionnel a été envoyé via le mailer array (R-MSG-01).
 */
function expectMailSent(string $recipient, string $subject, ?string $type = null): MailLog
{
    expect(config('mail.default'))->toBe('array');

    $query = MailLog::query()->where('recipient', $recipient)->where('subject', $subject);
    if ($type !== null) {
        $query->where('type', $type);
    }

    $log = $query->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBe(MailLog::STATUS_SENT);

    return $log;
}
