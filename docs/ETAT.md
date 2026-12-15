# État d'avancement KORI

_Mis à jour le 15/12/2026 (préprod HTTPS `preprod.koricaisse.com`)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01.3** (UI) sur socle **LOT 01.2** — finalisation préprod HTTPS |
| LOT 01.2 | Validé en CI ; VPS installé (`bd5fe4c`) — stack `kori-*` up, `/up` local 200 |
| LOT 01 (01.1) | Complet en CI ; recette Docker CI verte |
| Branche préprod HTTPS | `cursor/preprod-https-15a6` → PR vers `lot-01.2` |
| Lot suivant | LOT 02 — **interdit** sans validation produit |
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude conservé |
| URL préprod | `https://preprod.koricaisse.com` — **HTTPS live** (401 Basic, redirect 301, Bearer `/up` 200) |

## Distinction des boucles (ne pas confondre)

| Famille | Quoi | Chiffres de référence |
|---|---|---|
| **3 boucles Makefile / CI** | LOOP 1 Qualité · LOOP 2 Playwright · LOOP 3 Pest+migrations | Jobs GitHub Actions « CI » |
| **8 loops produit + LOOP 9 UI** | Qualité, E2E, non-régression, mobile, API, SaaS, mail, interop, UI/UX | Tableau ci-dessous |
| **Recette Docker CI** | Job « Recette Docker » = `deploy.sh` + `verify-server.sh` **dans GitHub Actions** | ≠ VPS `147.79.118.212` |
| **VPS réel** | Stack `kori-*` déjà up (`bd5fe4c`) ; HTTPS préprod = script root idempotent | Agent cloud : SSH `Permission denied` → script à lancer sur le VPS |
| **Playwright VPS** | Échec isolé `verify-server` (autres contrôles verts) | Fix : isolation cookies e2e + `shm_size` + wait `/up` — branche `cursor/playwright-vps-fix-f703` (empilée sur PR #5) |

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
| AGENTS.md + docs API/SAAS/SMTP/POS/MOBILE/INTEGRATIONS | Présents |
| Acceptation d’invitation | Page `Auth/AcceptInvitation.vue` (corrige 500 sur `/invitation/{token}`) |
| Script VPS | `scripts/install-kori-vps.ps1` (idempotent, rollback, `-WhatIf`) |

## LOT 01.3 — refonte UI/UX

| Domaine | État |
|---|---|
| Design system (émeraude, Plus Jakarta Sans, Lucide) | Conservé / validé propriétaire |
| Nom **KORI CAISSE** + composant Logo | Finalisation |
| Login split OHADA / shell catégorisé | Présent |
| Dashboard actions rapides permissionnées | Finalisation |
| Intégrations catalogue + webhooks avancés | Finalisation |
| Terminaux + Simulateur POS FR densifié | Finalisation |
| `make verify-ui` / `kori.ps1 verify-ui` (LOOP 9) | Présent |

## Preuves CI

Réf. LOT 01.2 PR #1 : [run 49622818042](https://github.com/warrzy/kori/actions/runs/49622818042) — **4/4 verts**.  
Réf. LOT 01.3 PR #3 (avant polish final) : [run 49628428539](https://github.com/warrzy/kori/actions/runs/49628428539) — **4/4 verts**.

| Job CI | Résultat |
|---|---|
| Qualité (LOOP 1) | ✅ |
| Tests backend + migrations (LOOP 3) | ✅ Pest **144 passed** (855 assertions) |
| Playwright (LOOP 2) | ✅ (scénarios LOT 01 + UI 01.3) |
| Recette Docker (≠ VPS) | ✅ **12/12** contrôles |

### Huit loops produit + LOOP 9

| # | Loop | État (15/12/2026) |
|---|---|---|
| 1 | Qualité | **Vert CI** |
| 2 | E2E Playwright | **Vert CI** |
| 3 | Non-régression LOT 01 | **Vert CI** — Pest 144 / 855 |
| 4 | Mobile | Inclus Playwright ; Capacitor non packagé |
| 5 | API | Auth jeton Feature + suite Pest |
| 6 | SaaS / Super Admin | Pages présentes ; Feature Super Admin encore partiels |
| 7 | Mail | Sandbox (Mailpit recette / log-array tests) ; **pas d’envoi réel** |
| 8 | Interop | WebhookSigner + IntegrationTest (sans HTTP externe) |
| 9 | UI/UX visuelle | `make verify-ui` + captures avant/après / final |

## Préprod HTTPS (15/12/2026)

| Élément | État |
|---|---|
| DNS A `preprod` → `147.79.118.212` | OK |
| HTTPS live | **Oui** — HSTS, `X-Robots-Tag: noindex`, HTTP→HTTPS 301, Basic Auth 401, Bearer `/up` 200 |
| Script `deploy/setup-preprod-https.sh` | Livré + durci (Basic Auth **non rotatif** par défaut) ; `smoke-preprod-https.sh` |
| Trusted proxies + `URL::forceScheme` | Code PR #5 |
| Fix Broken pipe `bootstrap.sh` | + `deploy/test-bootstrap-rnd.sh` |
| Playwright VPS | Autre agent / PR — hors périmètre HTTPS |
| Secrets GitHub `STAGING_*` | À configurer pour automatiser deploy + smoke |

## Blocages

1. **SSH agent cloud** : toujours `Permission denied` — pas d’accès root pour lire `/root/.kori-preprod-basic-auth` ni relancer le script depuis l’agent.
2. Mot de passe Basic Auth live ≠ proposition store initiale (généré sur le VPS) — source de vérité : `/root/.kori-preprod-basic-auth`.
3. Secrets `STAGING_*` absents → deploy Actions no-op. PR #5 **non mergée** sans ordre propriétaire.

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08).
- POS = simulateurs seulement (R-POS-07).
- Image prod / SMTP réel → LOT 13.
- Ne jamais réinitialiser la base `kori` de recette ; seulement `kori_test` / `kori_e2e`.
