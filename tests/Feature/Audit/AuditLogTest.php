<?php

declare(strict_types=1);

use App\Modules\Core\Audit\AuditLog;
use App\Modules\Core\Authorization\Role;
use Inertia\Testing\AssertableInertia as Assert;

it('[SC-01-16] liste les actions avec auteur et date', function (Role $role) {
    [$user, $company] = actingAsMember($role);
    $this->post('/caisses', ['code' => 'C-1', 'name' => 'Caisse']); // refusé au comptable, sans effet

    inCompany($company, fn () => app(App\Modules\Core\Audit\AuditLogger::class)->log('company.updated', $company, [], $company, $user));

    $this->get('/journal-audit')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Audit/Index')
        ->where('logs.data.0.action', 'company.updated')
        ->where('logs.data.0.user', $user->name)
        ->has('logs.data.0.created_at'));

    $this->get('/journal-audit?action=company.updated')->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));
})->with([Role::Owner, Role::Admin, Role::Accountant]);

it('[SC-01-16] interdit le journal aux caissiers et gestionnaires', function (Role $role) {
    actingAsMember($role);
    $this->get('/journal-audit')->assertForbidden();
})->with([Role::Cashier, Role::Manager]);

it('rend le journal immuable (R-AUD-02)', function () {
    [$user, $company] = actingAsMember(Role::Owner);
    $log = inCompany($company, fn () => app(App\Modules\Core\Audit\AuditLogger::class)->log('test', null, [], $company, $user));

    expect(fn () => $log->update(['action' => 'falsifié']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
    expect(AuditLog::query()->withoutGlobalScopes()->find($log->id)?->action)->toBe('test');
});
