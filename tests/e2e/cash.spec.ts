import { expect, login, logout, navigate, test, uniqueSuffix, USERS } from './fixtures';

test.describe.configure({ mode: 'serial' });

test.describe('Caisses et sessions', () => {
    const code = `E2E-${uniqueSuffix()}`.slice(0, 20);

    test('[SC-01-07] [SC-01-08] création d’une caisse et affectation d’un caissier', async ({ page }) => {
        await login(page, USERS.manager);
        await navigate(page, 'Caisses');
        await page.getByTestId('create-register').click();

        // Erreur métier : compte hors classe 57.
        await page.getByLabel('Code').fill(code);
        await page.getByLabel('Libellé').fill('Caisse de test e2e');
        await page.getByLabel('Compte SYSCOHADA').fill('521');
        await page.getByRole('button', { name: 'Créer la caisse' }).click();
        await expect(page.getByText('Le compte doit appartenir à la classe 57')).toBeVisible();

        await page.getByLabel('Compte SYSCOHADA').fill('5711');
        await page.getByTestId(`cashier-${USERS.cashier}`).getByRole('checkbox').check();
        await page.getByRole('button', { name: 'Créer la caisse' }).click();

        await expect(page.getByTestId('flash-success')).toContainText(`La caisse ${code} a été créée.`);
        await expect(page.getByRole('heading', { name: 'Caisse de test e2e' })).toBeVisible();
        await logout(page);
    });

    test('[SC-01-10] [SC-01-12] ouverture avec billetage puis clôture avec écart', async ({ page }) => {
        await login(page, USERS.cashier);
        await navigate(page, 'Caisses');
        await page.getByTestId(`register-${code}`).click();
        await page.getByTestId('open-session').click();

        await page.getByTestId('qty-note_10000').fill('2');
        await page.getByTestId('qty-note_5000').fill('3');
        await page.getByTestId('qty-coin_500').fill('4');
        await expect(page.getByTestId('counted-total')).toHaveText(/37\s000\sFCFA/);
        await page.getByTestId('submit-open').click();

        await expect(page.getByTestId('session-status')).toHaveText('Ouverte');
        await expect(page.getByTestId('opening-amount')).toHaveText(/37\s000\sFCFA/);

        // Persistance après actualisation.
        await page.reload();
        await expect(page.getByTestId('session-status')).toHaveText('Ouverte');
        await expect(page.getByTestId('opening-amount')).toHaveText(/37\s000\sFCFA/);

        await page.getByTestId('close-session').first().click();
        await page.getByTestId('mode-total').click();
        await page.getByTestId('count-total').fill('36500');
        await expect(page.getByTestId('closing-difference')).toHaveText(/-500\sFCFA/);
        await page.getByLabel("Justification de l'écart").fill('Erreur de rendu monnaie');
        await page.getByTestId('submit-close').click();

        await expect(page.getByTestId('session-status')).toHaveText('Clôturée');
        await expect(page.getByTestId('flash-warning')).toContainText('écart');
        await expect(page.getByTestId('session-difference')).toHaveText(/-500\sFCFA/);
        await logout(page);
    });

    test('[SC-01-13] validation par le comptable et verrouillage', async ({ page }) => {
        await login(page, USERS.accountant);
        await navigate(page, 'Sessions');
        await page.getByLabel('Statut').selectOption('closed');
        await page
            .getByRole('link', { name: new RegExp(`${code}-00001`) })
            .first()
            .click();

        page.once('dialog', (dialog) => void dialog.accept());
        await page.getByTestId('validate-session').click();
        await expect(page.getByTestId('session-status')).toHaveText('Validée');
        await expect(page.getByText('session verrouillée')).toBeVisible();
        await expect(page.getByTestId('validate-session')).toHaveCount(0);
        await logout(page);
    });

    test('[SC-01-11] écart d’ouverture à justifier', async ({ page }) => {
        await login(page, USERS.cashier);
        await navigate(page, 'Caisses');
        await page.getByTestId(`register-${code}`).click();
        await page.getByTestId('open-session').click();

        await page.getByTestId('mode-total').click();
        await page.getByTestId('count-total').fill('40000');
        await expect(page.getByTestId('opening-difference')).toHaveText(/\+3\s500\sFCFA/);
        await page.getByTestId('submit-open').click();
        await expect(page.getByText("justifiez l'écart")).toBeVisible();

        await page.getByLabel("Justification de l'écart").fill('Apport de monnaie du gérant');
        await page.getByTestId('submit-open').click();
        await expect(page.getByTestId('session-status')).toHaveText('Ouverte');
        await logout(page);
    });

    test('[SC-01-09] une caisse ouverte ne peut pas être désactivée', async ({ page }) => {
        await login(page, USERS.manager);
        await navigate(page, 'Caisses');
        await page.getByTestId(`register-${code}`).click();
        page.once('dialog', (dialog) => void dialog.accept());
        await page.getByTestId('toggle-register').click();
        await expect(page.getByTestId('error-register')).toHaveText(
            'Clôturez la session en cours avant de désactiver cette caisse.',
        );
        await logout(page);
    });
});
