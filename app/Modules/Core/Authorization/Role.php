<?php

declare(strict_types=1);

namespace App\Modules\Core\Authorization;

/**
 * Rôles d'un membre dans une entreprise (R-ROL-01) et matrice des permissions (R-ROL-02).
 */
enum Role: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Admin => 'Administrateur',
            self::Manager => 'Gestionnaire',
            self::Cashier => 'Caissier',
            self::Accountant => 'Comptable',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner, self::Admin => Permission::cases(),
            self::Manager => [
                Permission::TerminalsManage,
                Permission::DrawerOpenManual,
                Permission::PrinterTest,
                Permission::TicketReprint,
                Permission::MembersView,
                Permission::RegistersView,
                Permission::RegistersViewAll,
                Permission::RegistersManage,
                Permission::SessionsOperate,
                Permission::SessionsOperateAll,
                Permission::SessionsValidate,
                Permission::MovementsView,
                Permission::MovementsOperate,
                Permission::MovementsOperateAll,
                Permission::MovementsManage,
                Permission::MovementsReverse,
                Permission::ExpensesView,
                Permission::ExpensesSubmit,
                Permission::ExpensesApprove,
                Permission::ExpensesExecute,
                Permission::SalesView,
                Permission::SalesOperate,
                Permission::SalesManage,
            ],
            self::Cashier => [
                Permission::RegistersView,
                Permission::SessionsOperate,
                Permission::TicketReprint,
                Permission::MovementsView,
                Permission::MovementsOperate,
                Permission::ExpensesView,
                Permission::ExpensesSubmit,
                Permission::SalesView,
                Permission::SalesOperate,
            ],
            self::Accountant => [
                Permission::RegistersView,
                Permission::RegistersViewAll,
                Permission::SessionsValidate,
                Permission::AuditView,
                Permission::ReportsExport,
                Permission::MovementsView,
                Permission::ExpensesView,
                Permission::ExpensesApprove,
                Permission::ExpensesExecute,
                Permission::SalesView,
            ],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $r) => ['value' => $r->value, 'label' => $r->label()], self::cases());
    }
}
