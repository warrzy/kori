import { expect, login, navigate, openMenuIfMobile, PASSWORD, test, USERS } from './fixtures';
import fs from 'node:fs';
import path from 'node:path';

const OUT = path.resolve('storage/ui-captures/final');

test.describe('Captures finalisation LOT 01.3 @ui', () => {
    test.beforeAll(() => {
        fs.mkdirSync(OUT, { recursive: true });
    });

    test('parcours métier + shell', async ({ page }, testInfo) => {
        // Une seule série de captures « final » (desktop) pour éviter les doublons multi-projets.
        test.skip(testInfo.project.name !== 'desktop', 'Captures finales desktop uniquement');

        await page.setViewportSize({ width: 1440, height: 900 });
        await login(page, USERS.owner, PASSWORD);

        await expect(page.locator('[data-testid="brand-logo"]:visible').first()).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'dashboard.png'), fullPage: true });

        await navigate(page, 'Caisses');
        await page.screenshot({ path: path.join(OUT, 'caisses.png'), fullPage: true });

        await page.getByTestId('create-register').click();
        await expect(page.getByRole('heading', { name: /caisse/i }).first()).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'caisse-creation.png'), fullPage: true });

        await navigate(page, 'Sessions');
        await page.screenshot({ path: path.join(OUT, 'sessions.png'), fullPage: true });

        await navigate(page, 'Intégrations');
        await page.screenshot({ path: path.join(OUT, 'integrations.png'), fullPage: true });

        await navigate(page, 'Terminaux');
        await page.screenshot({ path: path.join(OUT, 'terminaux.png'), fullPage: true });

        await page.goto('/simulateur');
        await expect(page.getByRole('heading', { name: /Simulateur/i })).toBeVisible();
        await page.screenshot({ path: path.join(OUT, 'simulateur.png'), fullPage: true });

        await navigate(page, "Journal d'audit");
        await page.screenshot({ path: path.join(OUT, 'audit.png'), fullPage: true });

        await navigate(page, 'Membres');
        await page.screenshot({ path: path.join(OUT, 'membres.png'), fullPage: true });

        // Mobile shell
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/tableau-de-bord');
        await openMenuIfMobile(page);
        await page.screenshot({ path: path.join(OUT, 'mobile-menu.png'), fullPage: true });
    });

    test('super-admin démo', async ({ page }, testInfo) => {
        test.skip(testInfo.project.name !== 'desktop', 'Captures finales desktop uniquement');
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/connexion');
        await page.getByLabel('Adresse e-mail').fill('superadmin@kori.test');
        await page.locator('#password').fill(PASSWORD);
        await page.getByRole('button', { name: 'Se connecter' }).click();
        // TOTP éventuel : si challenge, on capture l’écran 2FA plutôt que d’échouer.
        await page.waitForTimeout(800);
        if (page.url().includes('/super-admin') || page.url().includes('/securite')) {
            await page.screenshot({ path: path.join(OUT, 'super-admin-entry.png'), fullPage: true });
        }
        const res = await page.goto('/super-admin/dashboard');
        await page.screenshot({
            path: path.join(OUT, res && res.status() < 400 ? 'super-admin-dashboard.png' : 'super-admin-blocked.png'),
            fullPage: true,
        });
        for (const [pathSeg, file] of [
            ['/super-admin/abonnements', 'super-admin-abonnements.png'],
            ['/super-admin/emails', 'super-admin-smtp.png'],
            ['/super-admin/utilisateurs', 'super-admin-users.png'],
        ] as const) {
            const r = await page.goto(pathSeg);
            if (r && r.status() < 500) {
                await page.screenshot({ path: path.join(OUT, file), fullPage: true });
            }
        }
    });
});
