#!/usr/bin/env node
/**
 * Vérifie que chaque scénario des lots livrés (contracts/scenarios.json) est
 * référencé par son identifiant [SC-LL-nn] dans au moins un test automatisé.
 * Usage : node scripts/check-scenarios.mjs [--lot=01]
 */
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const lotArg = process.argv.find((a) => a.startsWith('--lot='));
const { scenarios } = JSON.parse(readFileSync(join(root, 'contracts/scenarios.json'), 'utf8'));
// Sans --lot : tous les lots présents dans le contrat (01, 01.4, …).
const lots = lotArg ? [lotArg.split('=')[1]] : [...new Set(scenarios.map((s) => s.lot))];

function files(dir) {
    return readdirSync(dir).flatMap((name) => {
        const path = join(dir, name);
        if (statSync(path).isDirectory()) return files(path);
        return /\.(php|ts)$/.test(name) ? [path] : [];
    });
}

const sources = [...files(join(root, 'tests')), ...files(join(root, 'resources/js'))]
    .map((f) => readFileSync(f, 'utf8'))
    .join('\n');

const ids = new Set();
let missing = 0;
for (const scenario of scenarios) {
    if (ids.has(scenario.id)) {
        console.error(`✗ Identifiant en double : ${scenario.id}`);
        missing++;
    }
    ids.add(scenario.id);
    if (!lots.includes(scenario.lot)) continue;

    const covered = sources.includes(`[${scenario.id}]`);
    console.log(`${covered ? '✓' : '✗'} ${scenario.id} ${scenario.titre}`);
    if (!covered) missing++;
}

if (missing > 0) {
    console.error(`\n${missing} scénario(s) sans test.`);
    process.exit(1);
}
console.log(`\nTous les scénarios du/des lot(s) ${lots.join(', ')} sont couverts.`);
