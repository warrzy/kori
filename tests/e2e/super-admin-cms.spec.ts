import { expect, test } from './fixtures';

/**
 * Smoke CMS Super Admin — accès refusé sans compte plateforme (404, R-PLA-01).
 * Les parcours 2FA complets restent couverts côté Pest Feature.
 */
test.describe('CMS Super Admin @marketing @platform', () => {
    test('refuse /super-admin/site aux visiteurs', async ({ page }) => {
        const res = await page.goto('/super-admin/site');
        // Guest → redirect login ; jamais d’exposition de l’espace.
        expect(res).not.toBeNull();
        const status = res!.status();
        const url = page.url();
        expect(status === 404 || url.includes('/connexion') || url.includes('/login')).toBeTruthy();
    });

    test('routes CMS déclarées côté marketing public (navigation site)', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByTestId('brand-logo').first()).toBeVisible();
        await page.goto('/contact');
        await expect(page.getByLabel('Nom')).toBeVisible();
        await page.goto('/demo');
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    });
});
