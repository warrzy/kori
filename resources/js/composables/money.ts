import type { CurrencyCode } from '@/types';

/** Décimales de l'unité mineure par devise (miroir de App\Modules\Core\Enums\Currency). */
export const CURRENCY_DECIMALS: Record<CurrencyCode, number> = { XOF: 0, XAF: 0, GNF: 0, KMF: 0, CDF: 2 };

export const CURRENCY_SYMBOLS: Record<CurrencyCode, string> = {
    XOF: 'FCFA',
    XAF: 'FCFA',
    GNF: 'GNF',
    KMF: 'KMF',
    CDF: 'CDF',
};

/**
 * Formate un montant en unités mineures : 1250000 XOF → « 1 250 000 FCFA » (R-GEN-02).
 * Calcul en entiers jusqu'à l'affichage.
 */
export function formatMoney(amount: number, currency: CurrencyCode, options: { signed?: boolean } = {}): string {
    const decimals = CURRENCY_DECIMALS[currency];
    const formatter = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
        signDisplay: options.signed ? 'exceptZero' : 'auto',
    });

    return `${formatter.format(amount / 10 ** decimals)} ${CURRENCY_SYMBOLS[currency]}`;
}

/**
 * Convertit une saisie utilisateur (« 12 500 », « 12,50 ») en unités mineures entières.
 * Renvoie null si la saisie est vide ou invalide.
 */
export function parseMoneyInput(input: string, currency: CurrencyCode): number | null {
    const decimals = CURRENCY_DECIMALS[currency];
    const normalized = input.replace(/[\s  ]/g, '').replace(',', '.');
    if (normalized === '' || !/^\d+(\.\d+)?$/.test(normalized)) {
        return null;
    }

    const [units = '0', fraction = ''] = normalized.split('.');
    if (fraction.length > decimals) {
        return null;
    }

    return Number(units) * 10 ** decimals + Number(fraction.padEnd(decimals, '0') || '0');
}

/** Valeur faciale lisible d'une coupure : « note_10000 » → « Billet de 10 000 ». */
export function denominationLabel(key: string, value: number, currency: CurrencyCode): string {
    const kind = key.startsWith('note_') ? 'Billet' : 'Pièce';
    const decimals = CURRENCY_DECIMALS[currency];
    const face = new Intl.NumberFormat('fr-FR').format(value / 10 ** decimals);

    return `${kind} de ${face}`;
}

/** Total d'un billetage en unités mineures. */
export function denominationsTotal(denominations: Record<string, number>, quantities: Record<string, number>): number {
    return Object.entries(quantities).reduce((sum, [key, quantity]) => sum + (denominations[key] ?? 0) * quantity, 0);
}
