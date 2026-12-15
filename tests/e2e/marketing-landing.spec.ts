import { expect, test } from './fixtures';

test.describe('Site commercial LOT 01.4 @marketing', () => {
    test('landing desktop : marque, navigation, tarifs', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByTestId('brand-logo').first()).toBeVisible();
        await expect(page.getByRole('heading', { level: 1 })).toContainText(/OHADA|caisse/i);
        await expect(page.getByRole('navigation', { name: /principale|mobile/i }).first()).toBeVisible();
        await page.getByRole('link', { name: 'Tarifs' }).first().click();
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
});
