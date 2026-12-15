import { expect, login, logout, PASSWORD, test, uniqueSuffix, USERS } from './fixtures';

test.describe('Authentification', () => {
    test('[SC-01-01] inscription avec création de l’entreprise', async ({ page }) => {
        const suffix = uniqueSuffix().toLowerCase();
        await page.goto('/inscription');
        await page.getByLabel('Raison sociale').fill(`Boutique ${suffix}`);
        await page.getByLabel('Pays').selectOption('CM');
        await expect(page.getByTestId('currency')).toContainText('XAF');
        await page.getByLabel('Nom complet').fill('Paul Mbarga');
        await page.getByLabel('Adresse e-mail').fill(`paul.${suffix}@kori.test`);
        await page.locator('#password').fill('MotDePasse2026');
        await page.getByLabel('Confirmation').fill('MotDePasse2026');
        await page.getByLabel(/J'accepte les conditions/).check();
        await page.getByRole('button', { name: 'Créer mon compte' }).click();

        await expect(page).toHaveURL(/\/tableau-de-bord$/);
        await expect(page.getByTestId('flash-success')).toContainText('Bienvenue sur KORI');
        await expect(page.getByText('Créez votre première caisse', { exact: true })).toBeVisible();
    });

    test('[SC-01-01] validation du formulaire d’inscription en français', async ({ page }) => {
        await page.goto('/inscription');
        await page.getByRole('button', { name: 'Créer mon compte' }).click();
        await expect(page.getByText('Le champ raison sociale est obligatoire.')).toBeVisible();
        await expect(page.getByText('Le champ nom complet est obligatoire.')).toBeVisible();
    });

    test('[SC-01-02] échec puis succès de connexion, puis déconnexion', async ({ page }) => {
        await page.goto('/connexion');
        await page.getByLabel('Adresse e-mail').fill(USERS.owner);
        await page.locator('#password').fill('mauvais-mot-de-passe');
        await page.getByRole('button', { name: 'Se connecter' }).click();
        await expect(page.getByText('Ces identifiants ne correspondent à aucun compte.')).toBeVisible();

        await login(page, USERS.owner, PASSWORD);
        await expect(page.getByRole('heading', { name: 'Tableau de bord' })).toBeVisible();
        await logout(page);
    });

    test('[SC-01-03] demande de réinitialisation du mot de passe', async ({ page }) => {
        await page.goto('/connexion');
        await page.getByRole('link', { name: 'Mot de passe oublié ?' }).click();
        // Attendre la nouvelle page : la connexion a aussi un champ « Adresse e-mail ».
        await expect(page).toHaveURL(/\/mot-de-passe-oublie$/);
        await expect(page.getByRole('heading', { name: 'Mot de passe oublié' })).toBeVisible();
        await page.getByLabel('Adresse e-mail').fill(USERS.cashier2);
        await page.getByRole('button', { name: 'Envoyer le lien' }).click();
        await expect(page.getByRole('status')).toContainText('lien de réinitialisation');
    });
});
