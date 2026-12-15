import { afterEach, describe, expect, it, vi } from 'vitest';
import { uuid } from './uuid';

const UUID_V4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

describe('uuid', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('utilise crypto.randomUUID quand il est disponible', () => {
        expect(uuid()).toMatch(UUID_V4);
    });

    it('fonctionne hors contexte sécurisé (HTTP) sans crypto.randomUUID', () => {
        const real = globalThis.crypto;
        vi.stubGlobal('crypto', { getRandomValues: (a: Uint8Array) => real.getRandomValues(a) });
        const values = new Set(Array.from({ length: 50 }, () => uuid()));
        expect(values.size).toBe(50);
        for (const value of values) {
            expect(value).toMatch(UUID_V4);
        }
    });
});
