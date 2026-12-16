import { expect, test } from './fixtures';

test.describe('Site commercial LOT 01.4 @marketing', () => {
    test('landing : marque, navigation, tarifs', async ({ page }, testInfo) => {
        await page.goto('/');
        await expect(page.getByTestId('brand-logo').first()).toBeVisible();
        await expect(page.getByRole('heading', { level: 1 })).toContainText(/OHADA|caisse/i);

        // Desktop : nav principale visible. Tablette/mobile : menu hamburger puis nav mobile (v-if).
        const isDesktop = testInfo.project.name === 'desktop';
        if (isDesktop) {
            await expect(page.getByRole('navigation', { name: 'Navigation principale' })).toBeVisible();
            await page.getByRole('link', { name: 'Tarifs' }).first().click();
        } else {
            await page.getByRole('button', { name: 'Ouvrir le menu' }).click();
            const mobileNav = page.getByRole('navigation', { name: 'Navigation mobile' });
            await expect(mobileNav).toBeVisible();
            await mobileNav.getByRole('link', { name: 'Tarifs' }).click();
        }

        await expect(page).toHaveURL(/\/tarifs$/);
        await expect(page.getByText('Tarif à définir').first()).toBeVisible();
    });

    test('parcours contact envoie une demande', async ({ page }) => {
        await page.goto('/contact');
        await page.getByLabel('Nom').fill('Test E2E');
        await page.getByLabel('E-mail').fill('e2e-contact@example.com');
        await page.getByLabel('Message').fill('Message de test Playwright.');
        await page.getByRole('button', { name: 'Envoyer' }).click();
        await expect(page.getByText(/bien été envoyé|enregistrée/i)).toBeVisible({ timeout: 15000 });
    });

    test('souscription démarre sans paiement', async ({ page }) => {
        await page.goto('/souscription');
        await expect(page).toHaveURL(/\/souscription\//);
        await expect(page.getByText(/Aucun paiement|pas de paiement/i).first()).toBeVisible();
        await page.getByLabel(/comprends qu'aucun paiement/i).check();
        await page.getByRole('button', { name: 'Continuer' }).click();
        await expect(page.getByText(/Choisissez une offre|Offre/i).first()).toBeVisible({ timeout: 15000 });
    });

    test('landing : secteurs, product tour et écosystème', async ({ page }) => {
        await page.goto('/');
        // h2 secteurs (le h1 hero contient aussi « espace OHADA » → strict mode)
        await expect(page.getByRole('heading', { level: 2, name: /organisations de l.espace OHADA/i })).toBeVisible();
        await expect(page.getByText('Commerce de détail')).toBeVisible();
        await page.getByRole('tab', { name: 'API' }).click();
        await expect(page.getByRole('heading', { name: /Connecter votre SI/i })).toBeVisible();
        await expect(page.getByText('NABA TRANS')).toBeVisible();
        await expect(page.getByText('Disponible').first()).toBeVisible();
    });

    test('tarifs : comparateur d’offres', async ({ page }) => {
        await page.goto('/tarifs');
        await expect(page.getByTestId('pricing-comparator')).toBeVisible();
        await expect(page.getByRole('heading', { name: /Comparateur/i })).toBeVisible();
        await expect(page.getByRole('columnheader', { name: 'Découverte' })).toBeVisible();
    });
});
