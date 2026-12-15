import { defineConfig, devices } from '@playwright/test';

/**
 * LOOP 2 — tests fonctionnels de bout en bout, desktop et mobile.
 * Base dédiée « kori_e2e » réinitialisée par global-setup (php artisan kori:e2e-reset).
 * PW_CHANNEL=chrome permet d'utiliser le Chrome installé au lieu du Chromium de Playwright.
 */
const port = Number(process.env.E2E_PORT ?? 8010);
const channel = process.env.PW_CHANNEL || undefined;
// Sur le VPS, l'application e2e tourne dans son propre conteneur (base kori_e2e déjà réinitialisée).
const externalBaseUrl = process.env.E2E_BASE_URL;

export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: externalBaseUrl ? undefined : './tests/e2e/global-setup.ts',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    // Pas de relance automatique : un test instable doit être corrigé, pas masqué.
    retries: 0,
    // En conteneur VPS (E2E_BASE_URL), le reporter « github » n’apporte rien : list + html.
    reporter: externalBaseUrl
        ? [['list'], ['html', { open: 'never' }]]
        : process.env.CI
          ? [['github'], ['html', { open: 'never' }]]
          : [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: externalBaseUrl ?? `http://127.0.0.1:${port}`,
        locale: 'fr-FR',
        timezoneId: 'Africa/Abidjan',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        // Conteneur Docker : secours si /dev/shm reste trop petit malgré shm_size.
        ...(externalBaseUrl
            ? { launchOptions: { args: ['--disable-dev-shm-usage'] } }
            : {}),
    },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'], channel, viewport: { width: 1280, height: 800 } } },
        { name: 'tablet', use: { ...devices['iPad Mini'], browserName: 'chromium', channel } },
        { name: 'mobile', use: { ...devices['Pixel 7'], channel } },
    ],
    webServer: externalBaseUrl
        ? undefined
        : {
              command: `php artisan serve --env=e2e --host=127.0.0.1 --port=${port}`,
              url: `http://127.0.0.1:${port}/up`,
              reuseExistingServer: !process.env.CI,
              // Le serveur enfant doit charger .env.e2e (et donc la base kori_e2e), jamais .env.
              env: { APP_ENV: 'e2e' },
              timeout: 60_000,
          },
});
