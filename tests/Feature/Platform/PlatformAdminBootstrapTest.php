<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Core\Authorization\Role;
use App\Modules\Platform\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Support\Facades\Hash;

it('crée un Super Admin avec mot de passe aléatoire (jamais d’argument CLI)', function () {
    $this->artisan('kori:platform-admin', [
        'email' => 'bootstrap-admin@kori.test',
        '--name' => 'Bootstrap Admin',
        '--force' => true,
    ])->assertSuccessful();

    $user = User::query()->where('email', 'bootstrap-admin@kori.test')->firstOrFail();
    expect($user->is_platform_admin)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeFalse();

    expect(PlatformAuditLog::query()->where('action', 'platform.admin_created')->where('subject_label', 'bootstrap-admin@kori.test')->exists())
        ->toBeTrue();
});

it('refuse la promotion d’un membre client sans --force', function () {
    $company = Company::factory()->create();
    $member = CompanyFactory::addMember($company, Role::Owner);

    $this->artisan('kori:platform-admin', ['email' => $member->email])
        ->expectsConfirmation('Confirmer la promotion malgré les appartenances clientes ?', 'no')
        ->assertFailed();

    expect($member->fresh()->is_platform_admin)->toBeFalse();
});

it('promouvoir un membre client exige --force explicite', function () {
    $company = Company::factory()->create();
    $member = CompanyFactory::addMember($company, Role::Owner);

    $this->artisan('kori:platform-admin', [
        'email' => $member->email,
        '--force' => true,
    ])->assertSuccessful();

    expect($member->fresh()->is_platform_admin)->toBeTrue();
    expect(PlatformAuditLog::query()->where('action', 'platform.admin_promoted')->where('subject_label', $member->email)->exists())
        ->toBeTrue();
});

it('retire le rôle Super Admin avec --revoke --force', function () {
    $admin = User::factory()->create(['email' => 'to-revoke@kori.test']);
    $admin->forceFill(['is_platform_admin' => true])->save();

    $this->artisan('kori:platform-admin', [
        'email' => 'to-revoke@kori.test',
        '--revoke' => true,
        '--force' => true,
    ])->assertSuccessful();

    expect($admin->fresh()->is_platform_admin)->toBeFalse();
});
