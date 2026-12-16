# Stratégie de tests KORI

## Pyramide

| Niveau | Outil | Emplacement | Base |
|---|---|---|---|
| Unitaires PHP | Pest | `tests/Unit` | aucune |
| Fonctionnels PHP (HTTP, permissions, base) | Pest + Inertia testing | `tests/Feature` | `kori_test` (transaction annulée à chaque test) |
| Isolation entre entreprises | Pest | `tests/Feature/Isolation` | `kori_test` |
| Architecture | Pest arch + introspection | `tests/Feature/Architecture` | `kori_test` |
| Unitaires frontend | Vitest | `resources/js/**/*.test.ts` | aucune |
| Bout en bout | Playwright (desktop 1280×800, tablette iPad Mini, mobile Pixel 7) | `tests/e2e` | `kori_e2e` (réinitialisée avant la campagne) |
| Statique | Pint, PHPStan/Larastan niv. 6, ESLint, Prettier, vue-tsc | — | — |

## Règles

- Chaque scénario de `contracts/scenarios.json` est référencé par `[SC-LL-nn]` dans au moins
  un test ; contrôle : `node scripts/check-scenarios.mjs` (LOOP 3 et CI).
- Chaque règle `R-xxx-nn` modifiée ou ajoutée est couverte par un test.
- Toute nouvelle entité métier ajoute un cas au test d'isolation (404 sur la ressource d'une autre entreprise).
- La fixture Playwright `consoleGuard` fait échouer un test en cas d'erreur JavaScript,
  d'erreur console ou de réponse HTTP 5xx.
- **Aucun test désactivé, ignoré ou relancé automatiquement** (`retries: 0`) : un test instable se corrige.
- Seules `kori_test` et `kori_e2e` sont réinitialisées automatiquement ; `kori:e2e-reset` refuse toute base
  dont le nom ne se termine pas par `_e2e` et tout environnement de production.

## Où les tests s'exécutent

| Contexte | Commande | Contenu |
|---|---|---|
| Poste de dev | `make verify-fast` / `verify-feature` / `verify` / `verify-ui` / `verify-marketing` | LOOP 1 / 2 / 3 / 9 / 10 |
| GitHub Actions (chaque push) | `.github/workflows/ci.yml` | Qualité (+ contrôles marketing), Pest + migrations, Playwright |
| VPS de recette | `make verify-server` | Pint, PHPStan, migrations sur `kori_test`, Pest, Playwright conteneurisé sur `kori_e2e`, logs |
| Préprod HTTPS | `sudo bash deploy/setup-preprod-https.sh` (smoke inclus) | `/up`, `/connexion`, Basic Auth, Bearer skip, redirect HTTPS, noindex — **sans envoi mail réel** |
| Secrets bootstrap | `bash deploy/test-bootstrap-rnd.sh` | Non-régression Broken pipe (`set -o pipefail`) |

### LOOP 9 — UI/UX

- Commande : `make verify-ui` (Windows : `.\scripts\kori.ps1 verify-ui`)
- Contrôle des tokens (émeraude, Plus Jakarta Sans), ESLint, Prettier, `vue-tsc`, Vitest, Playwright
- Captures ciblées : `tests/e2e/ui-lot-01-3.spec.ts` → `storage/ui-captures/`

### LOOP 10 — Site commercial

- Commande : `make verify-marketing` (Windows : `.\scripts\kori.ps1 verify-marketing`)
- Contrôles structurels (routes publiques, CMS `/super-admin/site`, `kori:platform-admin`)
- Pest `tests/Feature/Marketing`, e2e `@marketing` (`tests/e2e/marketing-landing.spec.ts`)

### Dix loops (produit + UI + marketing) — rappel

1. Qualité · 2. E2E Playwright · 3. Non-régression LOT 01 · 4. Mobile · 5. API ·
6. SaaS / Super Admin · 7. Mail (`make verify-mail` — Mailpit / log — **pas d’envoi réel**) · 8. Interop · 9. UI/UX ·
10. Site commercial (`verify-marketing`)

Sur VPS, `deploy/verify-server.sh` couvre la validation technique complète après déploiement.
La bascule HTTPS ajoute les smokes documentés dans `deploy/setup-preprod-https.sh`.

Playwright sur le VPS **ne passe pas** par `preprod.koricaisse.com` ni Basic Auth : conteneur
`kori-playwright` → `E2E_BASE_URL=http://kori-e2e-server:8000` (réseau `kori-net`, base `kori_e2e`).
Le `.env` préprod (`SESSION_SECURE_COOKIE=true`) est surchargé dans Compose pour ce service.
Relance ciblée : `make verify-e2e-vps` / `bash deploy/verify-e2e.sh` (`--grep`, `--project`) ;
préflight refuse `session.secure=true` sur l’HTTP e2e (symptôme : login reste sur `/connexion`).

## Données de test

- Pest : fabriques (`database/factories`) et helpers `actingAsMember()`, `inCompany()` (`tests/Pest.php`).
- Playwright : `DemoSeeder` (deux entreprises, cinq rôles, trois caisses), mot de passe `Kori2026!`
  **uniquement** dans les bases de test ; la recette utilise un mot de passe aléatoire.
