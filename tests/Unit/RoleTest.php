<?php

declare(strict_types=1);

use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Authorization\Role;

it('applique la matrice des permissions (R-ROL-02)', function (Role $role, Permission $permission, bool $expected) {
    expect($role->can($permission))->toBe($expected);
})->with([
    [Role::Owner, Permission::CompanyManage, true],
    [Role::Admin, Permission::MembersManage, true],
    [Role::Manager, Permission::CompanyManage, false],
    [Role::Manager, Permission::MembersView, true],
    [Role::Manager, Permission::MembersManage, false],
    [Role::Manager, Permission::RegistersManage, true],
    [Role::Manager, Permission::SessionsValidate, true],
    [Role::Manager, Permission::AuditView, false],
    [Role::Cashier, Permission::RegistersView, true],
    [Role::Cashier, Permission::RegistersViewAll, false],
    [Role::Cashier, Permission::SessionsOperate, true],
    [Role::Cashier, Permission::SessionsOperateAll, false],
    [Role::Cashier, Permission::SessionsValidate, false],
    [Role::Accountant, Permission::SessionsOperate, false],
    [Role::Accountant, Permission::SessionsValidate, true],
    [Role::Accountant, Permission::AuditView, true],
]);

it('libelle les rôles en français (R-ROL-01)', function () {
    expect(array_column(Role::options(), 'label'))
        ->toBe(['Propriétaire', 'Administrateur', 'Gestionnaire', 'Caissier', 'Comptable']);
});
