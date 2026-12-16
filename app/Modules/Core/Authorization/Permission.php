<?php

declare(strict_types=1);

namespace App\Modules\Core\Authorization;

enum Permission: string
{
    case CompanyManage = 'company.manage';
    case MembersView = 'members.view';
    case MembersManage = 'members.manage';
    case RegistersView = 'registers.view';
    case RegistersViewAll = 'registers.view_all';
    case RegistersManage = 'registers.manage';
    case SessionsOperate = 'sessions.operate';
    case SessionsOperateAll = 'sessions.operate_all';
    case SessionsValidate = 'sessions.validate';
    case MovementsView = 'movements.view';
    case MovementsOperate = 'movements.operate';
    case MovementsOperateAll = 'movements.operate_all';
    case MovementsManage = 'movements.manage';
    case MovementsReverse = 'movements.reverse';
    case AuditView = 'audit.view';
    case ReportsExport = 'reports.export';
    case TerminalsManage = 'terminals.manage';
    case DrawerOpenManual = 'drawer.open_manual';
    case PrinterTest = 'printer.test';
    case TicketReprint = 'ticket.reprint';
    case ExpensesView = 'expenses.view';
    case ExpensesSubmit = 'expenses.submit';
    case ExpensesApprove = 'expenses.approve';
    case ExpensesApproveSenior = 'expenses.approve_senior';
    case ExpensesExecute = 'expenses.execute';
    case SalesView = 'sales.view';
    case SalesOperate = 'sales.operate';
    case SalesManage = 'sales.manage';
}
