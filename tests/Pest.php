<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Tenancy\CurrentCompany;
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
 * Connecte un Super Admin avec 2FA déjà validée en session (R-PLA-01).
 * Secret TOTP de démo local uniquement — jamais utiliséé en recette/prod.
 */
function actingAsPlatformAdmin(?User $user = null): User
{
    $user ??= User::factory()->create([
        'email' => 'superadmin-test-'.uniqid('', true).'@kori.test',
        'name' => 'Super Admin Test',
    ]);
    $user->forceFill([
        'is_platform_admin' => true,
        'email_verified_at' => now(),
        'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
        'two_factor_confirmed_at' => now(),
    ])->save();

    test()->actingAs($user);
    test()->withSession([
        \App\Modules\Platform\Http\Middleware\RequirePlatformSecondFactor::SESSION_2FA => time(),
        \App\Modules\Platform\Http\Middleware\RequirePlatformSecondFactor::SESSION_CONFIRMED => time(),
    ]);

    return $user;
}
