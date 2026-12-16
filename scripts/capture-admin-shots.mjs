/**
 * Captures Super Admin CMS / offres (local only).
 * Env: KORI_SHOT_EMAIL, KORI_SHOT_PASSWORD, BASE_URL, OUT_DIR
 * Secret TOTP attendu : JBSWY3DPEHPK3PXP (posé en base pour le compte shots).
 */
import { chromium } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';

const base = process.env.BASE_URL || 'http://127.0.0.1:8000';
const outDir = process.env.OUT_DIR || '/opt/cursor/artifacts/lot-01-4';
const email = process.env.KORI_SHOT_EMAIL || 'marketing-shots@kori.test';
const password = process.env.KORI_SHOT_PASSWORD;
if (!password) {
    console.error('KORI_SHOT_PASSWORD requis');
    process.exit(1);
}
mkdirSync(outDir, { recursive: true });

function totp(secretBase32, ts = Date.now()) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const clean = secretBase32.replace(/=+$/, '').toUpperCase();
    let bits = '';
    for (const c of clean) {
        const v = alphabet.indexOf(c);
        if (v < 0) continue;
        bits += v.toString(2).padStart(5, '0');
    }
    const bytes = [];
    for (let i = 0; i + 8 <= bits.length; i += 8) {
        bytes.push(parseInt(bits.slice(i, i + 8), 2));
    }
    const key = Buffer.from(bytes);
    const counter = Math.floor(ts / 1000 / 30);
    const buf = Buffer.alloc(8);
    buf.writeUInt32BE(0, 0);
    buf.writeUInt32BE(counter, 4);
    const hmac = createHmac('sha1', key).update(buf).digest();
    const offset = hmac[hmac.length - 1] & 0xf;
    const code =
        ((hmac[offset] & 0x7f) << 24) |
        ((hmac[offset + 1] & 0xff) << 16) |
        ((hmac[offset + 2] & 0xff) << 8) |
        (hmac[offset + 3] & 0xff);
    return String(code % 1_000_000).padStart(6, '0');
}

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });

await page.goto(`${base}/connexion`, { waitUntil: 'networkidle' });
await page.locator('#email').fill(email);
await page.locator('#password').fill(password);
await page.getByRole('button', { name: 'Se connecter' }).click();
await page.waitForURL(/securite|super-admin|tableau/, { timeout: 15000 });

if (page.url().includes('verification') || page.url().includes('challenge')) {
    await page.locator('#password').fill(password);
    await page.locator('#code').fill(totp('JBSWY3DPEHPK3PXP'));
    await page.getByRole('button', { name: 'Continuer' }).click();
    await page.waitForURL(/super-admin/, { timeout: 15000 });
}

const shots = [
    { name: 'admin-site-desktop', path: '/super-admin/site' },
    { name: 'admin-accueil-desktop', path: '/super-admin/site/accueil' },
    { name: 'admin-pages-desktop', path: '/super-admin/site/pages' },
    { name: 'offres-desktop', path: '/super-admin/offres' },
];

for (const s of shots) {
    await page.goto(`${base}${s.path}`, { waitUntil: 'networkidle' });
    await page.screenshot({ path: join(outDir, `${s.name}.png`), fullPage: true });
    console.log('saved', s.name, page.url());
}

await page.setViewportSize({ width: 390, height: 844 });
await page.goto(`${base}/super-admin/site`, { waitUntil: 'networkidle' });
await page.screenshot({ path: join(outDir, 'admin-site-mobile.png'), fullPage: true });
console.log('saved admin-site-mobile');

await browser.close();
