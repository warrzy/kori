# État d'avancement KORI

<<<<<<< HEAD
_Mis à jour le 15/12/2026 (LOT 01.4 mergé dans lot-01.2 ; deploy préprod KO agent)._

| Élément | Valeur |
|---|---|
| Lot | **LOT 01.4** — site commercial **mergé** dans `lot-01.2` |
| Tip `lot-01.2` | **`7a808ba`** (merge PR #9) |
| SHA CI 8/8 pré-merge | `8258869` / correctif Recette `eeb70dc` |
| Déploiement préprod | **Non exécuté** depuis l’agent (SSH + secrets `STAGING_*` absents) |
| Lot suivant | LOT 02 — **interdit** sans validation produit |
=======
_Mis à jour le 16/12/2026 (LOT 02 — mouvements de caisse)._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 02** — mouvements de caisse et brouillard |
| Socle | LOT 01.2 consolidé (tip `7a808ba`, PR #9 mergée) + UI émeraude |
| Branche | `lot-02-mouvements` (depuis `origin/lot-01.2` @ `7a808ba`) |
>>>>>>> 8dd54a5 (feat(caisse): LOT 02 mouvements, brouillard et CashBalanceProvider)
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude |

<<<<<<< HEAD
## Base / merge

- PR [#8](https://github.com/warrzy/kori/pull/8) mergée → `c7f9ac6`.
- PR [#9](https://github.com/warrzy/kori/pull/9) mergée (digitouch) → tip **`7a808ba`**.
- Deploy VPS à faire hors agent : `make deploy-staging REF=7a808ba08a4db18a9ff1feb39e1bfe5080210886`.

## LOT 01.4 — périmètre livré
=======
## LOT 02 — périmètre
>>>>>>> 8dd54a5 (feat(caisse): LOT 02 mouvements, brouillard et CashBalanceProvider)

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
<<<<<<< HEAD
| 1–3 | Makefile / CI | **8/8 vert** pré-merge (`8258869`) |
| 9 | UI/UX | Conservé (`verify-ui`) |
| 10 | Marketing | `verify-marketing` dans `lot-01.2` |

## Blocages

1. SSH agent cloud : `Permission denied` vers `root@147.79.118.212` — pas de deploy.
2. Secrets GitHub `STAGING_*` (env `recette`) absents — workflow deploy = no-op.
3. Préprod HTTPS : Basic Auth 401 sans pass VPS (`/root/.kori-preprod-basic-auth`).

## CI Recette Docker (corrigé, historique)

- Échec @ `8a56bed` : `toomanyrequests` ; correctif `eeb70dc` (ECR + retries + concurrency SHA).
=======
| 1–3 | Makefile / CI | À valider sur la PR LOT 02 |
| 9 | UI/UX | Conservé |
| 10 | Marketing | Conservé |

## Blocages

1. SSH agent cloud : Permission denied vers le VPS — pas de deploy depuis l'agent.
2. Recette VPS LOT 02 : à exécuter après CI verte (`make deploy-staging` / `make verify-server`).
>>>>>>> 8dd54a5 (feat(caisse): LOT 02 mouvements, brouillard et CashBalanceProvider)

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08) — volontaire.
- Pages légales seedées en **brouillon**.
- Pas de merge `main` / pas de prod.
