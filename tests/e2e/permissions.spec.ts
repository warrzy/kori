import { expect, login, navigate, openMenuIfMobile, test, USERS } from './fixtures';

test.describe('Permissions et isolation', () => {
    test('[SC-01-08] un caissier ne voit que ses caisses et pas l’administration', async ({ page }) => {
        await login(page, USERS.cashier);
        await openMenuIfMobile(page);
        const nav = page.getByRole('navigation', { name: 'Navigation principale' });
        await expect(nav.getByRole('link', { name: 'Caisses' })).toBeVisible();
        await expect(nav.getByRole('link', { name: 'Membres' })).toHaveCount(0);
        await expect(nav.getByRole('link', { name: 'Paramètres' })).toHaveCount(0);
        await expect(nav.getByRole('link', { name: "Journal d'audit" })).toHaveCount(0);

        await nav.getByRole('link', { name: 'Caisses' }).click();
        await expect(page.getByTestId('register-CAISSE-01')).toBeVisible();
        await expect(page.getByTestId('register-CAISSE-02')).toHaveCount(0);
        await expect(page.getByTestId('create-register')).toHaveCount(0);
    });

    test('[SC-01-04] page de paramètres interdite au caissier', async ({ page }) => {
        await login(page, USERS.cashier);
        const response = await page.goto('/parametres/entreprise');
        expect(response?.status()).toBe(403);
        await expect(page.getByRole('heading', { name: 'Accès refusé' })).toBeVisible();
    });

    test('[SC-01-14] une ressource d’une autre entreprise est introuvable', async ({ page }) => {
        await login(page, USERS.cashier);
        const response = await page.goto('/caisses/00000000-0000-7000-8000-000000000000');
        expect(response?.status()).toBe(404);
        await expect(page.getByRole('heading', { name: 'Page introuvable' })).toBeVisible();
    });

    test('[SC-01-15] changement d’entreprise active', async ({ page }) => {
        await login(page, USERS.owner);
        await openMenuIfMobile(page);
        await page.getByTestId('company-switch').selectOption({ label: 'Kori Dakar SARL' });
        await expect(page.getByTestId('flash-success')).toContainText('Kori Dakar SARL');
        await expect(page).toHaveURL(/\/tableau-de-bord$/);
        await navigate(page, 'Caisses');
        await expect(page.getByTestId('register-DKR-01')).toBeVisible();
        await expect(page.getByTestId('register-CAISSE-01')).toHaveCount(0);

        // Retour à Abidjan pour les autres tests.
        await openMenuIfMobile(page);
        await page.getByTestId('company-switch').selectOption({ label: 'Boutique Kori Abidjan' });
        await expect(page.getByTestId('flash-success')).toContainText('Boutique Kori Abidjan');
        await expect(page).toHaveURL(/\/tableau-de-bord$/);
    });
});
