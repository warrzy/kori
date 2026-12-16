# État d'avancement KORI

_Mis à jour le 16/12/2026 (~11:00 UTC)._

| Élément | Valeur |
|---|---|
| Tip `lot-01.2` | **`8b540a2`** (merge PR **#24** ventes ; inclut #21 Bugbot LOT02, #25 durcissement deploy) |
| Lot métier livré dans tip | LOT 01–03 + Expenses + SMTP + CMS + deploy GHA + **Sales MVP** |
| PR ouvertes | aucune critique — suite lots suivants / secrets staging |
| Déploiement VPS tip | **Bloqué** — secrets `STAGING_*` absents (workflow no-op) |
| Préprod HTTPS | `https://preprod.koricaisse.com` — **Basic Auth site à retirer** via `deploy/disable-preprod-basic-auth.sh` (PR KOR-23) |
| Production / `main` | **Non** |
| Marque UI | **KORI CAISSE** · émeraude |

Mémoire : `docs/HANDOVER.md` · tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20)–[#25](https://github.com/warrzy/kori/pull/25) | **Mergées** | Landing → Sales MVP inclus |

## Modules présents dans tip

| Module | Lot | Notes |
|---|---|---|
| Cash / CashMovements | 01–02 | Sessions, mouvements, brouillard (+ Bugbot #21) |
| Cash (clôtures) | 03 | X/Z, billetage, report |
| Expenses | 04 (mission) / 05 (docs) | Workflow validation + GED |
| Sales | 04 | Brouillon → finalisation VTE, encaissement espèces |
| Platform / Marketing / Billing | 01.4–01.5 | Landing, CMS, offres |
| Messaging | 01.6 | SMTP sandbox + historique |

## Blocages

1. Secrets GitHub env `recette` (`STAGING_*`) absents → deploy GHA no-op
2. SSH agent cloud : Permission denied
3. Basic Auth préprod : appliquer `sudo bash deploy/disable-preprod-basic-auth.sh` (owner SSH) puis smoke sans `-u`

**Intervention propriétaire** : `sudo bash deploy/setup-github-deploy.sh` sur VPS (tip avec #25) puis coller secrets `recette`.

## LOT 04 ventes (mergé #24)

MVP module `Sales` : brouillon, finalisation, numérotation VTE (`insertOrIgnore` PG), encaissement espèces → mouvement, isolation, pagination UI, FormErrors.
