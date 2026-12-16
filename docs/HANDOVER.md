# HANDOVER — mémoire persistante KORI (mission autonome)

_Constaté le **16/12/2026** (~11:00 UTC). Sources : `origin/lot-01.2`, GitHub Checks/PR, sonde HTTPS préprod. Ne pas inventer de pourcentages._

## 1. Tip et jalons Git

| Réf. | SHA | Rôle |
|---|---|---|
| Tip **`origin/lot-01.2`** (cet instant) | **`8b540a2`** | Merge PR **#24** Sales MVP (+ #21 Bugbot LOT02, #25 deploy harden) |
| Tip précédent | **`9a2c877`** | Merge #21 Bugbot LOT 02 |
| Avant | **`7ca8d85`** | Merge #25 durcissement deploy |
| Jalon post-#13 | **`6070c5e`** | Deploy GHA automatisé |

## 2. Pull requests (état réel)

| PR | Titre | État | Notes |
|---|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9)–[#14](https://github.com/warrzy/kori/pull/14), [#16](https://github.com/warrzy/kori/pull/16), [#17](https://github.com/warrzy/kori/pull/17), [#20](https://github.com/warrzy/kori/pull/20), [#22](https://github.com/warrzy/kori/pull/22)–[#23](https://github.com/warrzy/kori/pull/23) | Divers lots | **MERGÉES** | |
| [#13](https://github.com/warrzy/kori/pull/13) | Automatisation deploy GHA | **MERGÉE** | |
| [#21](https://github.com/warrzy/kori/pull/21) | Correctifs Bugbot LOT 02 | **MERGÉE** | |
| [#24](https://github.com/warrzy/kori/pull/24) | LOT 04 ventes MVP | **MERGÉE** | Tip `8b540a2` |
| [#25](https://github.com/warrzy/kori/pull/25) | Durcissement deploy (Bugbot) | **MERGÉE** | Wrappers root-owned, sudoers restreint |

## 3. Préprod / VPS / accès agents

| Contrôle | Résultat |
|---|---|
| `https://preprod.koricaisse.com/` | **HTTPS 401** + realm `"Préprod KORI CAISSE"` (attendu sans Basic Auth) |
| SSH agent cloud → `147.79.118.212:22` | **Permission denied** |
| Secrets GitHub env **`recette`** (`STAGING_*`) | **Absents** → `deploy-staging.yml` = **no-op** |
| Hostinger MCP VPS | Timeouts — non fiable |

## 4. Code applicatif (lot-01.2)

- `/` → landing marketing (guest) ; connecté → tableau de bord
- LOT 01.5 CMS Super Admin + LOT 01.6 Messaging/SMTP sandbox
- LOT 02 mouvements / brouillard (+ correctifs Bugbot #21)
- LOT 03 clôtures X/Z, billetage, report fonds
- LOT 04 Sales MVP : brouillon → finalisation VTE, encaissement espèces
- LOT 04 (mission) / LOT 05 (docs) : workflow dépenses + GED (`Expenses`)
- Deploy GHA + durcissement sudoers/wrappers (#13+#25)
- Pas de merge `main` / pas de production

## 5. Intervention unique propriétaire (bloquant ops)

1. Sur le VPS (root, après pull tip `8b540a2`) : `cd /var/www/kori && sudo bash deploy/setup-github-deploy.sh`  
   (crée `kori-deploy`, wrappers `/usr/local/lib/kori/gha-*.sh`, sudoers sans root ;
   `ssh-keyscan` en échec → arrêt — pas de `STAGING_KNOWN_HOSTS` factice).
2. Coller dans GitHub → Environments → **`recette`** :  
   `STAGING_HOST`, `STAGING_USER`, `STAGING_SSH_KEY`, `STAGING_KNOWN_HOSTS`  
   (+ optionnel `STAGING_PREPROD_URL`, `STAGING_BASIC_USER`, `STAGING_BASIC_PASS`)
3. Ne pas activer `setup_preprod_https` via GHA — HTTPS préprod reste une action root SSH.

Sans cela : deploy autonome et smokes préprod authentifiés restent bloqués.
