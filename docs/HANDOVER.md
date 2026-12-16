# HANDOVER — mémoire persistante KORI (mission autonome)

_Constaté le **16/12/2026** (~10:25 UTC). Sources : `origin/lot-01.2`, GitHub Checks/PR, sonde HTTPS préprod. Ne pas inventer de pourcentages._

## 1. Tip et jalons Git

| Réf. | SHA | Rôle |
|---|---|---|
| Tip **`origin/lot-01.2`** (cet instant) | **`6070c5e`** | Merge PR **#13** deploy GHA (+ #23 handover ; post-#16 SMTP) |
| Tip précédent | **`2492bd2`** | Merge #14 LOT 03 + #10 Super Admin CMS + #20 rapport |
| Jalon post-PR #9 | **`d2877d0`** | Landing ; **CI 4/4 verte** historique |

## 2. Pull requests (état réel)

| PR | Titre | État | Notes |
|---|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9) | LOT 01.4 landing | **MERGÉE** | `/` → `Marketing/Site/Home` |
| [#10](https://github.com/warrzy/kori/pull/10) | Super Admin CMS (LOT 01.5) | **MERGÉE** | Dans tip |
| [#11](https://github.com/warrzy/kori/pull/11) | smoke préprod + workflow `STAGING_*` | **MERGÉE** | |
| [#12](https://github.com/warrzy/kori/pull/12) | LOT 02 mouvements | **MERGÉE** | |
| [#13](https://github.com/warrzy/kori/pull/13) | Automatisation deploy GHA | **MERGÉE** | Tip `6070c5e` ; durcissement Bugbot en PR #25 |
| [#25](https://github.com/warrzy/kori/pull/25) | Durcissement deploy (Bugbot) | **OUVERTE** | Wrappers root-owned, sudoers restreint |
| [#14](https://github.com/warrzy/kori/pull/14) | LOT 03 clôtures | **MERGÉE** | |
| [#16](https://github.com/warrzy/kori/pull/16) | LOT 01.6 SMTP sandbox | **MERGÉE** | |
| [#17](https://github.com/warrzy/kori/pull/17) | Handover + tâches | **MERGÉE** | |
| [#20](https://github.com/warrzy/kori/pull/20) | Rapport HTML mission | **MERGÉE** | |
| [#21](https://github.com/warrzy/kori/pull/21) | Correctifs Bugbot LOT 02 | **OUVERTE** | Head `601355e` — fix PHPStan imports |
| [#22](https://github.com/warrzy/kori/pull/22) | LOT 04 workflow + GED | **MERGÉE** | Module `Expenses` |

## 3. Préprod / VPS / accès agents

| Contrôle | Résultat |
|---|---|
| `https://preprod.koricaisse.com/` | **HTTPS 401** + realm `"Préprod KORI CAISSE"` |
| SSH agent cloud → `147.79.118.212:22` | **Permission denied** |
| Secrets GitHub env **`recette`** (`STAGING_*`) | **Absents** → `deploy-staging.yml` = **no-op** |
| Hostinger MCP VPS | Timeouts — non fiable |

## 4. Code applicatif (lot-01.2)

- `/` → landing marketing (guest) ; connecté → tableau de bord
- LOT 01.5 CMS Super Admin + LOT 01.6 Messaging/SMTP sandbox
- LOT 02 mouvements / brouillard / CashBalanceProvider
- LOT 03 clôtures X/Z, billetage, report fonds
- LOT 04 (mission) / LOT 05 (docs) : workflow dépenses + GED (`Expenses`)
- Pas de merge `main` / pas de production

## 5. Intervention unique propriétaire (bloquant ops)

1. Sur le VPS (root, après pull tip) : `cd /var/www/kori && sudo bash deploy/setup-github-deploy.sh`  
   (crée `kori-deploy`, wrappers `/usr/local/lib/kori/gha-*.sh`, sudoers sans root ;
   `ssh-keyscan` en échec → arrêt — pas de `STAGING_KNOWN_HOSTS` factice).  
   Durcissement Bugbot : PR **#25** (à merger avant exécution idéalement).
2. Coller dans GitHub → Environments → **`recette`** :  
   `STAGING_HOST`, `STAGING_USER`, `STAGING_SSH_KEY`, `STAGING_KNOWN_HOSTS`  
   (+ optionnel `STAGING_PREPROD_URL`, `STAGING_BASIC_USER`, `STAGING_BASIC_PASS`)
3. Ne pas activer `setup_preprod_https` via GHA — HTTPS préprod reste une action root SSH.

Sans cela : deploy autonome et smokes préprod authentifiés restent bloqués.

## 6. Prochaine priorité métier

1. Merger **#13** (deploy auto) et **#21** (Bugbot LOT 02) dès CI verte
2. LOT officiel suivant : **ventes / facturation** (`docs/LOTS.md` LOT 04) ou compléter achats fournisseurs
3. Mobile Money / banque = LOT 07 / 08 officiels

## 7. Artefacts

- Rapport : `docs/rapport-mission.html`
- Preuves Basic Auth : `/opt/cursor/artifacts/preprod-proof/` (session agent)
