/**
 * Captures desktop/mobile du site commercial LOT 01.4.
 * Usage: node scripts/capture-marketing-shots.mjs [baseUrl] [outDir]
 */
import { chromium } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';

const base = process.argv[2] || 'http://127.0.0.1:8000';
const outDir = process.argv[3] || '/opt/cursor/artifacts/lot-01-4';
mkdirSync(outDir, { recursive: true });

const pages = [
    { name: 'landing', path: '/' },
    { name: 'fonctionnalites', path: '/fonctionnalites' },
    { name: 'tarifs', path: '/tarifs' },
    { name: 'solutions', path: '/solutions' },
    { name: 'integrations', path: '/integrations' },
    { name: 'materiel', path: '/materiel' },
    { name: 'souscription', path: '/souscription' },
    { name: 'contact', path: '/contact' },
    { name: 'inscription', path: '/inscription' },
    { name: 'faq', path: '/faq' },
];

const viewports = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'mobile', width: 390, height: 844 },
];

const browser = await chromium.launch({ channel: process.env.PW_CHANNEL || undefined });
const context = await browser.newContext();
const page = await context.newPage();

for (const vp of viewports) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    for (const p of pages) {
        await page.goto(`${base}${p.path}`, { waitUntil: 'networkidle' });
        // Attendre le brand
        await page.getByTestId('brand-logo').first().waitFor({ state: 'visible', timeout: 15000 }).catch(() => {});
        const file = join(outDir, `${p.name}-${vp.name}.png`);
        await page.screenshot({ path: file, fullPage: true });
        console.log('saved', file);
    }
}

// Comparateur (scroll into view on tarifs desktop)
await page.setViewportSize({ width: 1440, height: 900 });
await page.goto(`${base}/tarifs`, { waitUntil: 'networkidle' });
const cmp = page.getByTestId('pricing-comparator');
if (await cmp.count()) {
    await cmp.scrollIntoViewIfNeeded();
    await page.screenshot({ path: join(outDir, 'comparateur-desktop.png'), fullPage: false });
    console.log('saved comparateur-desktop.png');
}

await browser.close();
console.log('done', outDir);
