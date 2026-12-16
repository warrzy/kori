# État d'avancement KORI

_Mis à jour le 16/12/2026 (~13:00 UTC)._

| Élément | Valeur |
|---|---|
| Tip `lot-01.2` | **`1c587d4`** (merge PR **#27** LOT 01.4 ; inclut #29 préprod publique) |
| Lot métier livré dans tip | LOT 01–03 + Expenses + SMTP + CMS + Sales MVP + landing enrichie + préprod publique |
| PR ouvertes | [#30](https://github.com/warrzy/kori/pull/30) sécurité ouverture publique (rebase post-#27) |
| Déploiement VPS tip | Préprod **publique** live — secrets `STAGING_*` toujours absents (GHA deploy no-op) |
| Préprod HTTPS | `https://preprod.koricaisse.com` — **sans Basic Auth**, noindex, HSTS |
| Production / `main` | **Non** |
| Marque UI | **KORI CAISSE** · émeraude |

Mémoire : `docs/HANDOVER.md` · tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20)–[#25](https://github.com/warrzy/kori/pull/25), [#27](https://github.com/warrzy/kori/pull/27), [#29](https://github.com/warrzy/kori/pull/29) | **Mergées** | Landing enrichie → Sales MVP + préprod publique |
| [#30](https://github.com/warrzy/kori/pull/30) | **Ouverte** | Sécurité ouverture publique — rate limits, smokes, R-MKT-09 |

## Modules présents dans tip

| Module | Lot | Notes |
|---|---|---|
| Cash / CashMovements | 01–02 | Sessions, mouvements, brouillard (+ Bugbot #21) |
| Cash (clôtures) | 03 | X/Z, billetage, report |
| Expenses | 04 (mission) / 05 (docs) | Workflow validation + GED |
| Sales | 04 | Brouillon → finalisation VTE, encaissement espèces |
| Platform / Marketing / Billing | 01.4–01.5 | Landing enrichie (#27), CMS, offres |
| Messaging | 01.6 | SMTP sandbox + historique |

## Sécurité ouverture publique (audit 16/12)

| Contrôle | Résultat live |
|---|---|
| `/` sans Basic Auth | **200** Marketing/Site/Home |
| `APP_DEBUG` fuite 404 | **Non** (pas Ignition/Whoops) |
| Mailpit :8025 / DB / Redis / :8080 | **Non exposés** (probe TCP) |
| MDP démo historique `Kori2026!` | **Refusé** (422) |
| Rate limit login | Présent (tests Auth) |
| Gap corrigé | Throttle création `/souscription` + limiteurs nommés marketing |

## Blocages

1. Secrets GitHub env `recette` (`STAGING_*`) absents → deploy GHA no-op
2. SSH agent cloud : Permission denied (deploy via owner SSH / secrets)
3. Validation métier finale offres/prix/textes légaux → digitouch (checklist store, fin de parcours)

**Intervention propriétaire** : secrets `recette` + checklist commercialisation.

## LOT 01.4 — enrichissement site commercial (mergé #27)

- Landing : secteurs, product tour, matériel POS, écosystème NABA
- `/tarifs` : comparateur ; SEO OG/JSON-LD Blade ; LOOP 10 `verify-marketing`
- Captures : store `media/lot-01-4/`
