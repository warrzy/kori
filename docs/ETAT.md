# État d'avancement KORI

_Mis à jour le 16/12/2026 (LOT 02 — restack sur tip après merge PR #11)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 02** — mouvements de caisse et brouillard (`lot-02-mouvements`, PR #12) |
| Tip `lot-01.2` | **`4eb0393`** (merge PR #11 smoke préprod) |
| Socle | LOT 01.2 + UI émeraude + site commercial (PR #9) |
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude |

## Base / merge

- PR [#9](https://github.com/warrzy/kori/pull/9) mergée → tip `7a808ba` (landing).
- PR [#11](https://github.com/warrzy/kori/pull/11) mergée → tip **`4eb0393`** (smoke landing préprod).
- PR [#10](https://github.com/warrzy/kori/pull/10) Super Admin CMS : **ouverte** (restack LOT 02 sans l’attendre).
- PR [#12](https://github.com/warrzy/kori/pull/12) LOT 02 : restack + fix Prettier LOOP 1.

## LOT 02 — périmètre

| Domaine | État |
|---|---|
| Encaissements / décaissements | Module `CashMovements` |
| Journal + brouillard journalier | `/mouvements`, `/brouillard` |
| Catégories / tiers / justificatifs | `/categories-mouvements`, `/tiers` |
| `CashBalanceProvider` espèces | `MovementsCashBalanceProvider` |
| Séparation espèces / MoMo / banque | R-MOV-03 |
| Contre-passation | R-MOV-05 |
| Transferts entre caisses | R-MOV-11 |
| Bons PDF 58/80 mm | `/mouvements/{uuid}/bon.pdf` |
| Isolation `company_id` | Tests Feature + Isolation |
| Scénarios SC-02-01…04 (A/B/C/D) | `contracts/scenarios.json` + tests |

## LOT 01.4 — rappel

Site commercial mergé dans `lot-01.2` via PR #9 (`7a808ba`).

## Boucles

| # | Loop | État |
|---|---|---|
| 1–3 | Makefile / CI | Fix Prettier LOOP 1 sur #12 ; re-CI après restack |
| 9 | UI/UX | Conservé |
| 10 | Marketing | Conservé |

## Blocages

1. SSH agent cloud : Permission denied vers le VPS — pas de deploy depuis l'agent.
2. Secrets GitHub `STAGING_*` (env `recette`) absents — workflow deploy = no-op hors secrets.
3. Recette VPS LOT 02 : à exécuter après CI verte (`make deploy-staging` / `make verify-server`).

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08) — volontaire.
- Pages légales seedées en **brouillon**.
- Pas de merge `main` / pas de prod.
