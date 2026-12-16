/** Miroir de App\Modules\Cash\Http\Presenters\CashPresenter. */
import type { CurrencyCode, Money } from './index';

export type CashSessionStatus = 'open' | 'closed' | 'validated';

export interface UserRef {
    id: number;
    name: string;
}

export interface CashRegister {
    uuid: string;
    code: string;
    name: string;
    description: string | null;
    account_code: string;
    currency: CurrencyCode;
    cash_ceiling: number | null;
    cash_alert_threshold: number | null;
    is_active: boolean;
    open_session: {
        uuid: string;
        sequence: number;
        opened_at: string | null;
        opened_by: string | null;
        opening_amount: Money;
    } | null;
    cashiers: { id: number; name: string; email: string }[];
}

export type Denominations = Record<string, number>;

export interface CashSession {
    uuid: string;
    reference: string;
    sequence: number;
    status: CashSessionStatus;
    status_label: string;
    currency: CurrencyCode;
    register: { uuid: string; code: string; name: string } | null;
    opened_at: string | null;
    opened_by: UserRef | null;
    opening_amount: Money;
    opening_denominations: Denominations | null;
    opening_reference_amount: Money | null;
    opening_difference: Money;
    opening_note: string | null;
    closed_at: string | null;
    closed_by: UserRef | null;
    closing_expected_amount: Money | null;
    closing_counted_amount: Money | null;
    closing_denominations: Denominations | null;
    closing_difference: Money | null;
    closing_note: string | null;
    validated_at: string | null;
    validated_by: UserRef | null;
    validation_note: string | null;
}

export interface MemberOption {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
}

/** Synthèse clôture (ClosureSummary) — LOT 03. */
export interface ClosurePaymentLine {
    method: string;
    label: string;
    inflows: Money;
    outflows: Money;
    net: Money;
}

export interface ClosureSummary {
    opening: Money;
    cash_inflows: Money;
    cash_outflows: Money;
    expected: Money;
    counted: Money | null;
    difference: Money | null;
    float_carry: Money | null;
    payment_methods: ClosurePaymentLine[];
}
