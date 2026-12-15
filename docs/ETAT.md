# État d'avancement KORI

_Mis à jour le 15/12/2026 (après merge PR #2)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01.2 — Plateforme SaaS, API, SMTP, PWA, POS, intégrations** |
| LOT 01 (01.1) | Complet en CI ; recette **Docker CI** verte ; **VPS réel non déployé** (pas de clé SSH dans l’env agent) |
| Branche / dépôt | `lot-01.2` sur `github.com/warrzy/kori` |
| HEAD `lot-01.2` | **`65fa679`** — merge PR #2 (après PR #1 `26fca76`) |
| PR #2 | [PR #2](https://github.com/warrzy/kori/pull/2) **mergée** — HEAD testé `e95b1e3` ; CI [49628472122](https://github.com/warrzy/kori/actions/runs/49628472122) **4/4 verts** |
| Lot suivant | LOT 02 — **interdit** tant que validation produit / technique 01–01.2 non obtenue |
| Production / `main` | **Non** — pas de merge dans `main`, pas de déploiement prod |

## Distinction des boucles (ne pas confondre)

| Famille | Quoi | Chiffres de référence |
|---|---|---|
| **3 boucles Makefile / CI** | LOOP 1 Qualité · LOOP 2 Playwright · LOOP 3 Pest+migrations | Jobs GitHub Actions « CI » |
| **8 loops produit** | Qualité, E2E, non-régression, mobile, API, SaaS, mail, interop | Tableau ci-dessous |
| **Recette Docker CI** | Job « Recette Docker » = `deploy.sh` + `verify-server.sh` **dans GitHub Actions** | ≠ VPS `147.79.118.212` |
| **VPS réel** | `.\scripts\install-kori-vps.ps1` / `make deploy-staging` | **Non exécuté** (SSH : TCP 22 ouvert, `Permission denied` sans clé) |

## LOT 01.2 — état réel

| Domaine | État |
|---|---|
| Super Admin `/super-admin` + TOTP | Backend + pages Inertia |
| Billing / offres / limites | Backend + UI Super Admin ; tarifs R-ABO-08 non fixés |
| API `/api/v1` Sanctum | Backend + tests Feature auth jeton |
| Messaging | Architecture SMTP ; **recette VPS : Mailpit** (`kori-mailpit`, aucun port publié) ; **tests CI : mailer `array`/`log`** ; pas d’envoi externe |
| PWA / Capacitor-ready | manifest, SW statique, offline.html, `capacitor.config.json` (non packagé stores) |
| Hardware POS | Interfaces + **simulateurs uniquement** ; aucune compatibilité hardware réelle |
| Intégrations webhooks | Module `Integrations` + `/admin/integrations` + HMAC ; pas de modification des autres dépôts |
| Données démo | 2 entreprises **Burkina Faso** (Ouaga + Bobo) via `DemoSeeder` |
| Acceptation d’invitation | Page `Auth/AcceptInvitation.vue` |
| Script VPS Windows | `scripts/install-kori-vps.ps1` (idempotent, `-WhatIf`, rollback) |
| AGENTS.md + docs API/SAAS/SMTP/POS/MOBILE/INTEGRATIONS | Présents |

## Preuves CI (PR #2 HEAD `e95b1e3`)

Réf. : [run 49628472122](https://github.com/warrzy/kori/actions/runs/49628472122) — **4/4 verts**.

| Job CI | Résultat |
|---|---|
| Qualité (LOOP 1) | ✅ |
| Tests backend + migrations (LOOP 3) | ✅ Pest **144 passed** (855 assertions) |
| Playwright (LOOP 2) | ✅ **51 passed** |
| Recette Docker (≠ VPS) | ✅ **12/12** contrôles |

### Huit loops produit

| # | Loop | État (15/12/2026) |
|---|---|---|
| 1 | Qualité | **Vert CI** |
| 2 | E2E Playwright | **Vert CI** — 51 |
| 3 | Non-régression LOT 01 | **Vert CI** — Pest 144 / 855 |
| 4 | Mobile | Inclus Playwright 51 ; Capacitor non packagé |
| 5 | API | Auth jeton Feature + suite Pest |
| 6 | SaaS / Super Admin | Pages présentes ; Feature Super Admin encore partiels |
| 7 | Mail | Sandbox (Mailpit recette / log-array tests) ; **pas d’envoi réel** |
| 8 | Interop | WebhookSigner + IntegrationTest (sans HTTP externe) |

## Blocages

1. **Déploiement VPS** : SSH `root@147.79.118.212` joignable (TCP 22) mais **aucune clé** dans l’environnement agent → `Permission denied (publickey,password)`. Depuis Windows :
   ```powershell
   .\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2 -WhatIf
   .\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2
   .\scripts\kori.ps1 tunnel -Target root@147.79.118.212 -Port 8080
   ```
   Ou secrets GitHub `STAGING_*` (env `recette`) + workflow « Déploiement recette ».
2. URL `https://recette.koricaisse.com` : non confirmée depuis l’agent ; accès prévu via tunnel `localhost:8080`.
3. Pas de secrets `STAGING_*` côté Actions (deploy souvent *skipped*).

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08).
- POS = simulateurs seulement (R-POS-07).
- Image prod / SMTP réel → LOT 13.
- Ne jamais réinitialiser la base `kori` de recette ; seulement `kori_test` / `kori_e2e`.
