# État d'avancement KORI

_Mis à jour le 16/12/2026 (~10:25 UTC)._

| Élément | Valeur |
|---|---|
| Tip `lot-01.2` | **`6e39212`** (merge PR **#16** SMTP ; inclut #22 Expenses, #14 clôtures, #10 CMS) |
| Lot métier livré dans tip | LOT 01–03 + Expenses (workflow/GED) + SMTP + CMS |
| PR ouvertes | **#13** deploy auto · **#21** Bugbot LOT 02 |
| Déploiement VPS tip | **Non** — secrets `STAGING_*` absents + SSH agent refusé |
| Préprod HTTPS | `https://preprod.koricaisse.com` → **401 Basic Auth** |
| Production / `main` | **Non** |
| Marque UI | **KORI CAISSE** · émeraude |

Mémoire : `docs/HANDOVER.md` · tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#12](https://github.com/warrzy/kori/pull/12), [#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20), [#22](https://github.com/warrzy/kori/pull/22) | **Mergées** | Landing, smoke, LOT02, CMS, LOT03, SMTP, handover, rapport, Expenses |
| [#13](https://github.com/warrzy/kori/pull/13) | **Ouverte** | `setup-github-deploy.sh` + workflow deploy (CI relancée `2507e0c`) |
| [#21](https://github.com/warrzy/kori/pull/21) | **Ouverte** | Correctifs Bugbot High/Medium LOT 02 (PHPStan imports) |

## Modules présents dans tip

| Module | Lot | Notes |
|---|---|---|
| Cash / CashMovements | 01–02 | Sessions, mouvements, brouillard |
| Cash (clôtures) | 03 | X/Z, billetage, report |
| Expenses | 04 (mission) / 05 (docs) | Workflow validation + GED |
| Platform / Marketing / Billing | 01.4–01.5 | Landing, CMS, offres |
| Messaging | 01.6 | SMTP sandbox + historique |

## Blocages

1. Secrets GitHub env `recette` (`STAGING_*`) absents → deploy GHA no-op
2. SSH agent cloud : Permission denied
3. Basic Auth préprod : smokes authentifiés sans `STAGING_BASIC_*`

**Intervention propriétaire** : `sudo bash deploy/setup-github-deploy.sh` sur VPS puis coller secrets `recette`.

## LOT 04 ventes (branche `cursor/lot-04-ventes-4891`)

MVP module `Sales` : brouillon, finalisation, numérotation VTE, encaissement espèces → mouvement, isolation.
