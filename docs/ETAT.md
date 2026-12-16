# État d'avancement KORI

_Mis à jour le 16/12/2026 (LOT 01.5 — restack #10 sur tip après merge PR #12 + #17)._

| Élément | Valeur |
|---|---|
| Lot en cours (cette branche) | **LOT 01.5** — Super Admin + CMS (`lot-01.5-super-admin-cms`, PR #10) |
| Tip `lot-01.2` | **`9a3ed00`** (merge PR **#17** handover ; socle + PR **#12** LOT 02) |
| Jalon CI 4/4 post-landing | **`d2877d0`** (LOOP 1/2/3 + Recette Docker **success**) |
| Landing marketing | **Dans tip** (PR #9 → `7a808ba`) |
| LOT 02 mouvements | **Mergé** (`5f22034`) — CI verts avant merge |
| Déploiement VPS tip | **Non exécuté** depuis agent (SSH Permission denied + secrets `STAGING_*` absents) |
| Préprod HTTPS | `https://preprod.koricaisse.com` → **401 Basic Auth** (actif) |
| Production / `main` | **Non** — pas de merge `main`, pas de prod |
| Marque UI | **KORI CAISSE** · design émeraude |

Mémoire détaillée : `docs/HANDOVER.md` · file de tâches : `docs/AUTONOMOUS-TASKS.json`.

## Pull requests

| PR | État | Détail |
|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9) | **Mergée** | LOT 01.4 landing |
| [#11](https://github.com/warrzy/kori/pull/11) | **Mergée** | Smoke landing + workflow prêt `STAGING_*` |
| [#12](https://github.com/warrzy/kori/pull/12) | **Mergée** | LOT 02 mouvements / brouillard / CashBalanceProvider |
| [#17](https://github.com/warrzy/kori/pull/17) | **Mergée** | Handover + AUTONOMOUS-TASKS (`9a3ed00`) |
| [#10](https://github.com/warrzy/kori/pull/10) | **Ouverte** | Super Admin CMS (LOT 01.5) — restackée sur tip |
| [#13](https://github.com/warrzy/kori/pull/13) | **Ouverte** | Automatisation deploy GHA + `setup-github-deploy.sh` |
| [#14](https://github.com/warrzy/kori/pull/14) / [#18](https://github.com/warrzy/kori/pull/18) | **Ouvertes** | LOT 03 clôtures (doublon — préférer #14 plus complet) |
| [#16](https://github.com/warrzy/kori/pull/16) / [#19](https://github.com/warrzy/kori/pull/19) | **Ouvertes** | SMTP / messaging |

## LOT 01.5 — périmètre (cette branche)

| Domaine | État |
|---|---|
| Bootstrap `kori:platform-admin` | Durci : mdp aléatoire, confirmation promo client, `--force`, audit |
| CMS `/super-admin/site/accueil` | Édition héro / extrait / contenu / SEO ; slug `home` verrouillé |
| CMS contacts + demandes-démo | Routes dédiées + filtres |
| Offres `kori:plans:install` | Idempotent, non écrasant (test) |
| Dashboard Super Admin | Compteurs site / leads / intents réels |
| Tests Pest Platform + Marketing | 35 verts localement |
| Docs store | `docs/super-admin-cms.md` (Project store) |

## LOT 02 — dans tip

| Domaine | État |
|---|---|
| Encaissements / décaissements | Module `CashMovements` |
| Journal + brouillard | `/mouvements`, `/brouillard` |
| Catégories / tiers / justificatifs | Présent |
| `CashBalanceProvider` espèces | `MovementsCashBalanceProvider` |
| Bons PDF 58/80 mm | Présent |
| Scénarios SC-02 | Présents + tests |

## LOT 01.4 — rappel

Landing `/` → `SiteController@home` (plus de redirect login anonyme). CMS `/super-admin/site/*`, souscription, leads, SEO noindex.

## Boucles

| # | Loop | État constaté |
|---|---|---|
| 1–3 + Recette | CI | Verts sur `d2877d0` / PR #12 avant merge ; **à revalider** sur PR #10 restackée |
| 9 | UI/UX | Script présent |
| 10 | Marketing | `verify-marketing` étendu (CMS + Pest Platform) |

## Blocages

1. **SSH agent cloud** : port 22 ouvert, **Permission denied** — pas de deploy direct.
2. **Secrets GitHub `STAGING_*`** (env `recette`) **absents** — workflow deploy = **no-op**.
3. **Basic Auth préprod** : smokes authentifiés nécessitent credentials VPS ou `STAGING_BASIC_*`.
4. **Hostinger MCP VPS** : timeouts list VM — ops non fiables via ce canal.
5. **Merge PR #10** → `lot-01.2` : après CI verte post-restack.

**Intervention propriétaire unique** : sur le VPS après pull tip, `sudo bash deploy/setup-github-deploy.sh` (PR #13) puis coller les secrets dans GitHub → Environments → `recette`.

## Dette / vigilance

- Tarifs offres non fixés (R-ABO-08) — volontaire.
- Pages légales seedées en **brouillon** — publication après validation métier.
- Pas de merge `main` / pas de prod.
- Doublons PR LOT 03 / SMTP à consolider avant merge.

## LOT 03 — en cours (branche `lot-03-clotures`, PR #14)

| Domaine | État |
|---|---|
| Billetage / solde théorique vs physique | ClosureSummary |
| Rapports X/Z PDF/Excel | Présent sur branche |
| Report du fonds | Présent |
| Règles R-CLO | Documentées |
| Scénario SC-03-01 | Présent |

