/** Miroir des données partagées par HandleInertiaRequests (app/Modules/Core/Http/Middleware). */

export type CurrencyCode = 'XOF' | 'XAF' | 'GNF' | 'KMF' | 'CDF';

export type Permission =
    | 'company.manage'
    | 'members.view'
    | 'members.manage'
    | 'registers.view'
    | 'registers.view_all'
    | 'registers.manage'
    | 'sessions.operate'
    | 'sessions.operate_all'
    | 'sessions.validate'
    | 'movements.view'
    | 'movements.operate'
    | 'movements.operate_all'
    | 'movements.manage'
    | 'movements.reverse'
    | 'audit.view'
    | 'reports.export'
    | 'terminals.manage'
    | 'drawer.open_manual'
    | 'printer.test'
    | 'ticket.reprint'
    | 'expenses.view'
    | 'expenses.submit'
    | 'expenses.approve'
    | 'expenses.approve_senior'
    | 'expenses.execute'
    | 'sales.view'
    | 'sales.operate'
    | 'sales.manage';

export type RoleValue = 'owner' | 'admin' | 'manager' | 'cashier' | 'accountant';

export interface Money {
    amount: number;
    currency: CurrencyCode;
    formatted: string;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
}

export interface CurrentCompany {
    uuid: string;
    name: string;
    country: string;
    currency: CurrencyCode;
    currency_symbol: string;
    currency_decimals: number;
    timezone: string;
}

export interface Auth {
    user: AuthUser | null;
    company: CurrentCompany | null;
    role: { value: RoleValue; label: string } | null;
    permissions: Permission[];
    companies: { uuid: string; name: string; role: string }[];
}

export interface Flash {
    success: string | null;
    warning: string | null;
    error: string | null;
    integration_secret?: string | null;
    integration_uuid?: string | null;
}

export interface PageProps {
    [key: string]: unknown;
    app: {
        name: string;
        environment?: string;
        simulator_available?: boolean;
    };
    auth: Auth;
    flash: Flash;
    errors: Record<string, string>;
}

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
