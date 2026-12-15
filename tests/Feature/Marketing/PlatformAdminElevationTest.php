<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;

beforeEach(function () {
    $this->artisan(InstallDefaultPlans::class);
});

it('refuse l’accès Super Admin aux non-administrateurs plateforme (404)', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    $this->actingAs($user)->get('/super-admin/dashboard')->assertNotFound();
    $this->actingAs($user)->get('/super-admin/site')->assertNotFound();
});

it('n’autorise aucune auto-élévation publique de is_platform_admin', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);

    // Hors fillable + discard silencieux interdit → mass-assignment refusé.
    expect(fn () => $user->fill(['is_platform_admin' => true])->save())
        ->toThrow(MassAssignmentException::class);
    expect($user->fresh()->is_platform_admin)->toBeFalse();

    $this->post('/inscription', [
        'name' => 'Intrus',
        'email' => 'intrus-platform@example.com',
        'password' => 'MotDePasse123',
        'password_confirmation' => 'MotDePasse123',
        'company_name' => 'Intrus SARL',
        'country' => 'CI',
        'terms' => true,
        'is_platform_admin' => true,
    ])->assertRedirect(route('dashboard'));

    $created = User::query()->where('email', 'intrus-platform@example.com')->firstOrFail();
    expect($created->is_platform_admin)->toBeFalse();
});
