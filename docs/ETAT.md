# État d'avancement KORI

_Mis à jour le 16/12/2026 (~10:40 UTC)._

| Élément | Valeur |
|---|---|
| Tip `lot-01.2` | **`6070c5e`** (merge PR **#13** deploy + **#23** ; tip précédent SMTP/Expenses/CMS) |
| Lot métier livré dans tip | LOT 01–03 + Expenses + SMTP + CMS + deploy GHA |
| PR ouvertes | **#21** Bugbot LOT 02 · **#24** ventes MVP · **#25** durcissement deploy |
| Déploiement VPS tip | **Bloqué** — secrets `STAGING_*` absents (workflow no-op) |
| Préprod HTTPS | `https://preprod.koricaisse.com` → **401 Basic Auth** (attendu sans credentials) |
| Production / `main` | **Non** |
| Marque UI | **KORI CAISSE** · émeraude |

Mémoire : `docs/HANDOVER.md` · tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20), [#22](https://github.com/warrzy/kori/pull/22), [#13](https://github.com/warrzy/kori/pull/13), [#23](https://github.com/warrzy/kori/pull/23) | **Mergées** | Landing → deploy auto inclus |
| [#21](https://github.com/warrzy/kori/pull/21) | **Ouverte** | Bugbot LOT 02 — LOOP1–3 verts ; Recette en cours ; 2 findings Bugbot restants |
| [#24](https://github.com/warrzy/kori/pull/24) | **Ouverte** | LOT 04 ventes MVP + correctifs Bugbot High/Medium (lock draft, affectation caisse, pagination, erreurs) |
| [#25](https://github.com/warrzy/kori/pull/25) | **Ouverte** | Durcissement `setup-github-deploy` post-#13 |

## Modules présents dans tip

| Module | Lot | Notes |
|---|---|---|
| Cash / CashMovements | 01–02 | Sessions, mouvements, brouillard |
| Cash (clôtures) | 03 | X/Z, billetage, report |
| Expenses | 04 (mission) / 05 (docs) | Workflow validation + GED |
| Platform / Marketing / Billing | 01.4–01.5 | Landing, CMS, offres |
| Messaging | 01.6 | SMTP sandbox + historique |
| Sales (PR #24) | 04 | Brouillon → finalisation VTE (hors tip tant que non mergé) |

## Blocages

1. Secrets GitHub env `recette` (`STAGING_*`) absents → deploy GHA no-op
2. SSH agent cloud : Permission denied
3. Basic Auth préprod : smokes authentifiés sans `STAGING_BASIC_*` (401 sans auth = OK)

**Intervention propriétaire** : `sudo bash deploy/setup-github-deploy.sh` sur VPS puis coller secrets `recette`.

## LOT 04 ventes (branche `cursor/lot-04-ventes-4891`, PR #24)

MVP module `Sales` : brouillon, finalisation, numérotation VTE, encaissement espèces → mouvement, isolation.
Bugbot High : affectation caisse via `CashMovementPolicy` (R-CAI-05) + lock draft anti-race ; Mediums UI/devise/séquence/timezone ; tests Pest dédiés.
Correctifs Bugbot : lock+devise entreprise, affectation caisse, séquence année TZ, pagination, FormErrors.
