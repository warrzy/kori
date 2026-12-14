import { describe, expect, it } from 'vitest';
import { denominationLabel, denominationsTotal, formatMoney, parseMoneyInput } from './money';

describe('formatMoney', () => {
    it('formate le franc CFA sans décimales', () => {
        expect(formatMoney(1_250_000, 'XOF')).toBe('1 250 000 FCFA');
    });

    it('formate le franc congolais avec deux décimales', () => {
        expect(formatMoney(1250, 'CDF')).toBe('12,50 CDF');
    });

    it('affiche le signe des écarts', () => {
        expect(formatMoney(-500, 'XOF', { signed: true })).toBe('-500 FCFA');
        expect(formatMoney(500, 'XOF', { signed: true })).toBe('+500 FCFA');
        expect(formatMoney(0, 'XOF', { signed: true })).toBe('0 FCFA');
    });
});

describe('parseMoneyInput', () => {
    it('lit les saisies françaises', () => {
        expect(parseMoneyInput('12 500', 'XOF')).toBe(12_500);
        expect(parseMoneyInput('12,5', 'CDF')).toBe(1250);
        expect(parseMoneyInput('0', 'XOF')).toBe(0);
    });

    it('rejette les saisies invalides', () => {
        expect(parseMoneyInput('', 'XOF')).toBeNull();
        expect(parseMoneyInput('-5', 'XOF')).toBeNull();
        expect(parseMoneyInput('12,5', 'XOF')).toBeNull();
        expect(parseMoneyInput('abc', 'XOF')).toBeNull();
    });
});

describe('billetage', () => {
    const xof = { note_10000: 10000, note_5000: 5000, coin_500: 500 };

    it('[SC-01-10] calcule le total du billetage', () => {
        expect(denominationsTotal(xof, { note_10000: 2, note_5000: 3, coin_500: 4 })).toBe(37_000);
    });

    it('libelle les coupures', () => {
        expect(denominationLabel('note_10000', 10000, 'XOF')).toBe('Billet de 10 000');
        expect(denominationLabel('coin_500', 500, 'XOF')).toBe('Pièce de 500');
    });
});
