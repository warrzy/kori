<?php

declare(strict_types=1);

use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Core\Authorization\Role;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;

beforeEach(function () {
    $this->artisan(InstallDefaultPlans::class);
});

it('délivre un jeton API par appareil et lit /auth/me (R-API-02)', function () {
    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);
    $user->forceFill(['current_company_id' => $company->id])->save();

    $login = $this->postJson('/api/v1/auth/token', [
        'email' => $user->email,
        'password' => 'password',
        'device_id' => 'device-test-1',
        'device_name' => 'Téléphone de test',
        'platform' => 'android',
    ]);

    $login->assertCreated()->assertJsonPath('data.token_type', 'Bearer');
    $token = $login->json('data.token');
    expect($token)->toBeString()->not->toBeEmpty();

    $this->withToken($token)
        ->withHeader('X-Company', $company->uuid)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.user.email', $user->email);
});
