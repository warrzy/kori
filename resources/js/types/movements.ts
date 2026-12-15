/** Miroir de App\Modules\CashMovements\Http\Presenters\MovementPresenter. */
import type { CurrencyCode, Money } from './index';

export type MovementType = 'inflow' | 'outflow';
export type PaymentMethod = 'cash' | 'mobile_money' | 'bank';
export type MovementStatus = 'posted' | 'reversed';

export interface CashMovement {
    uuid: string;
    number: string;
    sequence: number;
    type: MovementType;
    type_label: string;
    payment_method: PaymentMethod;
    payment_method_label: string;
    currency: CurrencyCode;
    amount: Money;
    signed_amount: number;
    label: string;
    note: string | null;
    status: MovementStatus;
    status_label: string;
    recorded_at: string | null;
    register: { uuid: string; code: string; name: string } | null;
    session: { uuid: string; reference: string } | null;
    category: MovementCategory | null;
    party: Party | null;
    recorded_by: { id: number; name: string } | null;
    reverses_uuid: string | null;
    attachments: MovementAttachment[];
    is_posted: boolean;
}

export interface MovementCategory {
    uuid: string;
    code: string;
    name: string;
    direction: 'inflow' | 'outflow' | 'both';
    direction_label: string;
    is_active: boolean;
}

export interface Party {
    uuid: string;
    type: 'customer' | 'supplier' | 'other';
    type_label: string;
    name: string;
    reference: string | null;
    phone: string | null;
    email: string | null;
    is_active: boolean;
}

export interface MovementAttachment {
    uuid: string;
    original_name: string;
    mime: string;
    size: number;
}
