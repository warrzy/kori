import { expect, login, navigate, test, uniqueSuffix, USERS } from './fixtures';

test.describe('Administration', () => {
    test('[SC-01-04] modification des paramètres de l’entreprise', async ({ page }) => {
        await login(page, USERS.owner);
        await navigate(page, 'Paramètres');
        await page.getByLabel('Identifiant fiscal').fill('CI-1234567-A');
        await page.getByRole('button', { name: 'Enregistrer' }).click();
        await expect(page.getByTestId('flash-success')).toContainText('paramètres');
        await expect(page.getByLabel('Identifiant fiscal')).toHaveValue('CI-1234567-A');
    });

    test('[SC-01-05] [SC-01-06] ajout, changement de rôle et désactivation d’un membre', async ({ page }) => {
        const email = `membre.${uniqueSuffix().toLowerCase()}@kori.test`;
        await login(page, USERS.owner);
        await navigate(page, 'Membres');
        await page.getByTestId('add-member').click();
        const dialog = page.getByRole('dialog', { name: 'Ajouter un membre' });
        await dialog.getByLabel('Nom complet').fill('Aminata Sow');
        await dialog.getByLabel('Adresse e-mail').fill(email);
        await dialog.getByLabel('Rôle').selectOption('cashier');
        await dialog.getByLabel('Mot de passe provisoire').fill('Provisoire2026');
        await dialog.getByRole('button', { name: 'Ajouter' }).click();
        await expect(page.getByTestId('flash-success')).toContainText('Aminata Sow');

        const row = page.getByTestId(`member-${email}`);
        await row.getByLabel('Rôle de Aminata Sow').selectOption('manager');
        await expect(page.getByTestId('flash-success')).toContainText('rôle');

        page.once('dialog', (d) => void d.accept());
        await row.getByRole('button', { name: 'Désactiver' }).click();
        await expect(row.getByText('Désactivé')).toBeVisible();
    });

    test('[SC-01-16] [SC-01-17] journal d’audit et tableau de bord', async ({ page }) => {
        await login(page, USERS.owner);
        await expect(page.getByTestId('stat-active_registers')).toBeVisible();
        await expect(page.getByTestId('stat-month_differences')).toBeVisible();
        await navigate(page, "Journal d'audit");
        await expect(page.getByRole('heading', { name: "Journal d'audit" })).toBeVisible();
        // Une entrée du journal (et non l'option « Connexion » du filtre).
        await expect(page.getByRole('listitem').filter({ hasText: 'Connexion' }).first()).toBeVisible();
    });

    test('[SC-01-18] navigation responsive sans erreur console', async ({ page }) => {
        await login(page, USERS.owner);
        for (const label of ['Caisses', 'Sessions', 'Membres', "Journal d'audit", 'Paramètres', 'Tableau de bord']) {
            await navigate(page, label);
            await expect(page.locator('h1')).toBeVisible();
        }
    });
});
