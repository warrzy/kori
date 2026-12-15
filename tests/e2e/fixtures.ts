import { expect, test as base, type Page } from '@playwright/test';

export const PASSWORD = 'Kori2026!';

export const USERS = {
    owner: 'proprietaire@kori.test',
    manager: 'gestionnaire@kori.test',
    cashier: 'caissier@kori.test',
    cashier2: 'caissier2@kori.test',
    accountant: 'comptable@kori.test',
} as const;

/**
 * Fixture « consoleGuard » : tout test échoue s'il produit une erreur JavaScript,
 * une erreur console ou une réponse serveur 5xx (CLAUDE.md, LOOP 2).
 */
export const test = base.extend<{ consoleGuard: void }>({
    consoleGuard: [
        async ({ page }, use) => {
            const problems: string[] = [];
            page.on('pageerror', (error) => problems.push(`pageerror: ${error.message}`));
            page.on('console', (message) => {
                // Les 4xx attendus (403/404/422 testés volontairement) sont tracés par le navigateur : on les ignore.
                if (message.type() === 'error' && !/status of 4\d\d/.test(message.text())) {
                    problems.push(`console: ${message.text()}`);
                }
            });
            page.on('response', (response) => {
                if (response.status() >= 500) {
                    problems.push(`HTTP ${response.status()} ${response.url()}`);
                }
            });
            await use();
            expect(problems, 'Erreurs navigateur détectées').toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };

export async function login(page: Page, email: string, password: string = PASSWORD): Promise<void> {
    await page.goto('/connexion');
    await page.getByLabel('Adresse e-mail').fill(email);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Se connecter' }).click();

    try {
        await expect(page).toHaveURL(/\/tableau-de-bord$/, { timeout: 15_000 });
    } catch (error) {
        // Diagnostic sans secret : URL + messages visibles (CSRF 419, identifiants, accès désactivé…).
        const url = page.url();
        const alerts = await page.locator('[role="alert"], [role="status"], .text-red-800').allTextContents();
        const flash = alerts
            .map((t) => t.trim())
            .filter(Boolean)
            .slice(0, 5);
        throw new Error(
            `Login bloqué : attendu /tableau-de-bord, obtenu ${url}` +
                (flash.length ? ` | messages: ${flash.join(' | ')}` : '') +
                ' | causes fréquentes VPS : SESSION_SECURE_COOKIE sur e2e HTTP, CSRF 419, seed kori_e2e',
            { cause: error },
        );
    }
}

export async function logout(page: Page): Promise<void> {
    await openMenuIfMobile(page);
    await page.getByTestId('logout').click();
    await expect(page).toHaveURL(/\/connexion$/);
}

/** Sur mobile, la navigation est dans un tiroir. */
export async function openMenuIfMobile(page: Page): Promise<void> {
    const toggle = page.getByTestId('menu-toggle');
    if ((await toggle.isVisible()) && (await toggle.getAttribute('aria-expanded')) !== 'true') {
        await toggle.click();
        await expect(page.getByRole('navigation', { name: 'Navigation principale' })).toBeInViewport();
    }
}

export async function navigate(page: Page, label: string): Promise<void> {
    await openMenuIfMobile(page);
    const nav = page.getByRole('navigation', { name: 'Navigation principale' });
    await nav.getByRole('link', { name: label, exact: true }).click();
    // Attendre la nouvelle page (lien actif dans le nouveau rendu) avant toute autre action.
    await expect(nav.getByRole('link', { name: label, exact: true })).toHaveAttribute('aria-current', 'page');
    const toggle = page.getByTestId('menu-toggle');
    if (await toggle.isVisible()) {
        await expect(toggle).toHaveAttribute('aria-expanded', 'false');
    }
}

export function uniqueSuffix(): string {
    return `${Date.now().toString(36)}${Math.floor(Math.random() * 1000)}`.toUpperCase();
}
