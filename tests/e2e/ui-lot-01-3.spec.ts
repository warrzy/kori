import { expect, login, PASSWORD, test, USERS } from './fixtures';
import path from 'node:path';
import fs from 'node:fs';

/**
 * LOOP 9 — captures UI LOT 01.3 (desktop). Les PNG sont écrits sous storage/ui-captures
 * puis copiables vers le store agent (media/lot-01-3/after).
 */
const OUT = path.resolve('storage/ui-captures');

test.describe('UI LOT 01.3 @ui', () => {
    test.beforeAll(() => {
        fs.mkdirSync(OUT, { recursive: true });
    });

    test('login split + accroche OHADA', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/connexion');
        await expect(page.getByRole('heading', { name: 'Connexion' })).toBeVisible();
        await expect(page.getByText(/espace OHADA/i).first()).toBeVisible();
        await expect(page.getByText(/SYSCOHADA/i)).toHaveCount(0);
        await expect(page.getByText('KORI CAISSE').first()).toBeVisible();
        await expect(page.getByTestId('toggle-password')).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'login-desktop.png'), fullPage: true });

        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/connexion');
        await expect(page.getByRole('heading', { name: 'Connexion' })).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'login-mobile.png'), fullPage: true });
    });

    test('shell, dashboard, intégrations, terminaux, simulateur', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await login(page, USERS.owner, PASSWORD);

        await expect(page.getByRole('heading', { name: 'Tableau de bord' })).toBeVisible();
        await expect(page.getByTestId('network-indicator')).toBeVisible();
        await expect(page.getByTestId('stat-active_registers')).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'dashboard.png'), fullPage: true });

        await page.goto('/admin/integrations');
        await expect(page.getByRole('heading', { name: 'Intégrations' })).toBeVisible();
        await expect(page.getByTestId('app-naba-trans')).toBeVisible();
        await expect(page.getByText('GitHub')).toHaveCount(0);
        await page.screenshot({ path: path.join(OUT, 'integrations.png'), fullPage: true });

        await page.goto('/terminaux');
        await expect(page.getByRole('heading', { name: 'Terminaux de caisse' })).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'terminaux.png'), fullPage: true });

        await page.goto('/simulateur');
        await expect(page.getByRole('heading', { name: 'Simulateur POS' })).toBeVisible();
        await expect(page.getByText(/FCFA|XOF|XAF/i).first()).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'simulateur.png'), fullPage: true });
    });
});
