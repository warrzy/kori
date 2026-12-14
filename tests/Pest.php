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
