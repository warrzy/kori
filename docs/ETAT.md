# État d'avancement KORI

_Mis à jour le 15/12/2026 (reprise LOT 01.2)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01.2 — Plateforme SaaS, API, SMTP, PWA, POS, intégrations** |
| LOT 01 (01.1) | Complet en CI ; recette Docker CI verte ; **déploiement VPS réel encore à exécuter** |
| Branche / dépôt | `lot-01.2` / reprise agent `cursor/reprise-lot-01-2-36b0` sur `github.com/warrzy/kori` |
| Lot suivant | LOT 02 — **interdit** tant que validation produit / technique 01–01.2 non obtenue |

## LOT 01.2 — état réel

| Domaine | État |
|---|---|
| Super Admin `/super-admin` + TOTP | Backend + pages Inertia |
| Billing / offres / limites | Backend + UI Super Admin |
| API `/api/v1` Sanctum | Backend + tests Feature auth jeton |
| Messaging SMTP sandbox | Backend + UI emails plateforme |
| PWA / Capacitor-ready | manifest, SW, offline.html, `capacitor.config.json` |
| Hardware POS + simulateurs | Backend + pages Terminaux / Simulateur / Rapport |
| Intégrations webhooks | Module `Integrations` + `/admin/integrations` + tests |
| AGENTS.md + docs API/SAAS/SMTP/POS/MOBILE/INTEGRATIONS | Présents |

## Boucles / 8 loops produit

Réf. CI : [run 49620506260](https://github.com/warrzy/kori/actions/runs/49620506260) sur `7675efb` (PR #1) — **4/4 verts**.

| # | Loop | État (15/12/2026) |
|---|---|---|
| 1 | Qualité | **Vert CI** (Pint, PHPStan, ESLint, Prettier, vue-tsc, Vitest, build) |
| 2 | E2E Playwright | **Vert CI** — **51 passed** |
| 3 | Non-régression LOT 01 | **Vert CI** — Pest **144 passed** (855 assertions) |
| 4 | Mobile | Inclus dans Playwright 51 ; Capacitor non packagé |
| 5 | API | Auth jeton Feature + suite Pest 144 |
| 6 | SaaS / Super Admin | Pages présentes ; tests Feature Super Admin encore partiels |
| 7 | Mail | Architecture + sandbox ; pas d'envoi réel en tests |
| 8 | Interop | WebhookSigner + IntegrationTest (sans HTTP externe) |

Recette Docker CI (`verify-server`) : **12/12 verts**. VPS réel : **non déployé**.

## Blocages

1. SSH VPS / déploiement recette réel toujours hors portée de certains environnements agent.
2. Ne pas déployer en **production** sans autorisation explicite.

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08).
- Aucune compatibilité hardware réelle déclarée.
- Image prod / SMTP réel → LOT 13.
