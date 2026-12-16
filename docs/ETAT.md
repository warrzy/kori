# État d'avancement KORI

_Mis à jour le 16/12/2026 (~11:30 UTC)._

| Élément | Valeur |
|---|---|
| Tip `lot-01.2` | **`fe5cde9`** (docs post-merges ; contenu Sales = `8b540a2` / #24) |
| Lot métier livré dans tip | LOT 01–03 + Expenses + SMTP + CMS + deploy GHA + **Sales MVP** |
| Lot actif | **LOT 01.4** enrichissement landing — branche `lot-01.4-landing-page` (PR ouverte vers `lot-01.2`, **sans merge**) |
| Déploiement VPS tip | **Bloqué** — secrets `STAGING_*` absents (workflow no-op) |
| Préprod HTTPS | `https://preprod.koricaisse.com` — **Basic Auth site à retirer** via `deploy/disable-preprod-basic-auth.sh` (PR KOR-23) |
| Production / `main` | **Non** |
| Marque UI | **KORI CAISSE** · émeraude |

Mémoire : `docs/HANDOVER.md` · tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20)–[#25](https://github.com/warrzy/kori/pull/25) | **Mergées** | Landing → Sales MVP inclus |
| LOT 01.4 enrichissement | **Ouverte** → `lot-01.2` | Secteurs, product tour, écosystème, comparateur, SEO OG/JSON-LD, LOOP 10 |

## Modules présents dans tip

| Module | Lot | Notes |
|---|---|---|
| Cash / CashMovements | 01–02 | Sessions, mouvements, brouillard (+ Bugbot #21) |
| Cash (clôtures) | 03 | X/Z, billetage, report |
| Expenses | 04 (mission) / 05 (docs) | Workflow validation + GED |
| Sales | 04 | Brouillon → finalisation VTE, encaissement espèces |
| Platform / Marketing / Billing | 01.4–01.5 | Landing, CMS, offres |
| Messaging | 01.6 | SMTP sandbox + historique + CLI `kori:mail:*` (PR KOR-26) |

## Blocages

1. Secrets GitHub env `recette` (`STAGING_*`) absents → deploy GHA no-op
2. SSH agent cloud : Permission denied
3. Basic Auth préprod : appliquer `sudo bash deploy/disable-preprod-basic-auth.sh` (owner SSH) puis smoke sans `-u`

**Intervention propriétaire** : `sudo bash deploy/setup-github-deploy.sh` sur VPS (tip avec #25) puis coller secrets `recette`.

## LOT 04 ventes (mergé #24)

MVP module `Sales` : brouillon, finalisation, numérotation VTE (`insertOrIgnore` PG), encaissement espèces → mouvement, isolation, pagination UI, FormErrors.

## LOT 01.4 — enrichissement site commercial (en cours PR)

Base déjà livrée via #9. Écarts brief comblés sur `lot-01.4-landing-page` :

- Landing : secteurs, product tour (onglets), matériel POS, écosystème NABA (dispo vs en cours)
- `/tarifs` : comparateur d’offres (limites/features Super Admin)
- SEO : canonical, Open Graph, JSON-LD, `robots` noindex hors prod
- Lien « Site commercial » depuis l’app connectée (`/fonctionnalites`)
- LOOP 10 : `make verify-marketing` (correctif motifs `kori:platform-admin`)
- Captures : store `media/lot-01-4/` (+ artifacts)

**Hors périmètre** : merge, deploy prod, LOT 02, paiement réel, écrasement d’offres.
