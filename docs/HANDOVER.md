# HANDOVER — mémoire persistante KORI (mission autonome)

_Constaté le **16/12/2026** (~00:06 UTC). Sources : `origin/lot-01.2`, GitHub Checks/PR, sonde HTTPS préprod, test port SSH. Ne pas inventer de pourcentages._

## 1. Tip et jalons Git

| Réf. | SHA | Rôle |
|---|---|---|
| Tip **`origin/lot-01.2`** (cet instant) | **`5f22034`** | Merge PR **#12** LOT 02 (après #11 `4eb0393`) (smoke landing + workflow `STAGING_*`) |
| Jalon post-PR #9 | **`d2877d0`** | Docs ETAT après merge landing ; **CI 4/4 verte** (LOOP 1, 2, 3, Recette Docker) |
| Merge landing | **`7a808ba`** | Merge PR **#9** (LOT 01.4 site commercial) |

Branche de travail mémoire autonome : `cursor/handover-tasks-4891` (basée sur `origin/lot-01.2`).

## 2. Pull requests (état réel)

| PR | Titre | État | Notes constatées |
|---|---|---|---|
| [#9](https://github.com/warrzy/kori/pull/9) | LOT 01.4 landing marketing | **MERGÉE** | Tip historique `7a808ba` / docs `d2877d0` |
| [#11](https://github.com/warrzy/kori/pull/11) | deploy smoke préprod | **MERGÉE** (16/12 ~00:03) | Dans tip `4eb0393` ; CI tip en cours (LOOP 1/3 verts, LOOP 2 + Recette `in_progress`) |
| [#10](https://github.com/warrzy/kori/pull/10) | Super Admin CMS (LOT 01.5) | **OUVERTE** | Head actuel `f00bb9d` ; @ `71c2d6b` : LOOP 1/2/3 + Recette Docker **success** |
| [#12](https://github.com/warrzy/kori/pull/12) | LOT 02 mouvements | **MERGÉE** | Merge `5f22034` ; CI LOOP1/2/3+Recette verts |
| [#13](https://github.com/warrzy/kori/pull/13) | Automatisation deploy GHA | **OUVERTE** | Branche `cursor/deploy-automation-4891` — setup SSH propriétaire requis |

## 3. Préprod / VPS / accès agents

| Contrôle | Résultat |
|---|---|
| `https://preprod.koricaisse.com/` | **HTTPS 401** + `WWW-Authenticate: Basic realm="Préprod KORI CAISSE"` (Basic Auth **actif**) |
| Port SSH `147.79.118.212:22` | **Ouvert** |
| Auth SSH depuis agent cloud | **Permission denied** (pas de clé déployée côté agent) |
| Secrets GitHub env **`recette`** (`STAGING_*`) | **Absents** → workflow `deploy-staging.yml` = **no-op** (notice + skip) |
| Hostinger MCP VPS | Timeouts répétés sur list VM ; auth/plugin **partiel** — non fiable pour ops |

Fichier Basic Auth sur VPS (hors git) : `/root/.kori-preprod-basic-auth` (voir `docs/DEPLOIEMENT.md`).

## 4. Code applicatif (lot-01.2)

- Route **`/`** → `SiteController@home` (`app/Modules/Marketing/public-routes.php`) — **plus de redirect login** pour les anonymes ; utilisateur connecté → tableau de bord.
- Auth métier : `/connexion`, `/inscription` (module Identity).
- CMS commercial : `/super-admin/site/*` (pages, FAQ, SEO, leads, médias) — présent dans `lot-01.2` ; enrichissements bootstrap/CMS dans PR #10.
- SMTP : architecture Super Admin `/super-admin/emails` + Mailpit en recette Docker (voir `docs/SMTP.md`).
- Pas de merge `main` / pas de production déclarée.

## 5. Intervention unique propriétaire (bloquant ops)

Une seule action humaine débloque le déploiement autonome et les smokes préprod :

1. Sur le VPS (root) : `cd /var/www/kori && sudo bash deploy/setup-github-deploy.sh`  
   (crée `kori-deploy`, wrappers `/usr/local/lib/kori/gha-*.sh`, sudoers sans root,
   affiche secrets ; `ssh-keyscan` en échec → arrêt).
2. Coller dans GitHub → Environments → **`recette`** :  
   `STAGING_HOST`, `STAGING_USER`, `STAGING_SSH_KEY`, `STAGING_KNOWN_HOSTS`  
   (détail : `docs/DEPLOIEMENT.md` §6).
3. Optionnel smoke HTTPS/landing :  
   `STAGING_PREPROD_URL`, `STAGING_BASIC_USER`, `STAGING_BASIC_PASS`.
4. HTTPS préprod (hors GHA) : `sudo bash deploy/setup-preprod-https.sh`.

Sans cela : workflow GHA = no-op ; SSH agent reste refusé.

## 6. Boucles de vérification

| Loop | Commande / job CI | Sur tip `d2877d0` |
|---|---|---|
| 1 Qualité | `make verify-fast` / job Qualité | success |
| 2 Playwright | `make verify-feature` / Playwright | success |
| 3 Backend | `make verify` (partie Pest) / Tests backend | success |
| Recette Docker | job Recette Docker | success |
| 9 UI | `make verify-ui` | présent |
| 10 Marketing | `make verify-marketing` | présent |

## 7. Documents liés

| Fichier | Usage |
|---|---|
| `docs/AUTONOMOUS-TASKS.json` | File de tâches P0–P3 machine-lisible |
| `docs/ETAT.md` | État d’avancement (mis à jour sur cette branche) |
| `docs/DEPLOIEMENT.md` | Recette VPS, secrets, smokes |
| `docs/SMTP.md` | Messagerie / Mailpit |
| `docs/SAAS.md` | Super Admin / offres |
| `docs/RECETTE-FINALE.md` | Checklist avant validation lot |

## 8. Règles pour agents suivants

- Un lot à la fois ; pas de merge `main` / prod sans validation produit.
- Ne pas skip/affaiblir de tests.
- Travailler en worktree isolé si checkout partagé.
- Mettre à jour ce fichier + `AUTONOMOUS-TASKS.json` + `ETAT.md` après chaque jalon réel.
- Ne jamais committer de secrets ni journaliser Basic Auth / `.recette-credentials`.


## 9. Preuves préprod (agent, 16/12/2026)

Sans credentials Basic Auth, seules les réponses 401 sont accessibles :

- Captures : Basic Auth dialog + page nginx 401 sur `/` et `/connexion`
- Vidéo : `/opt/cursor/artifacts/preprod-proof/preprod_koricaisse_basic_auth_401_root_et_connexion.mp4`
- Headers : `HTTP/2 401`, realm `Préprod KORI CAISSE`, HSTS, `x-robots-tag: noindex`

La landing Marketing/Site/Home **dans le code** est correcte (`public-routes.php`) ; la vérification post-Basic Auth attend `STAGING_BASIC_*` ou lecture de `/root/.kori-preprod-basic-auth` via SSH.

## 10. Rapport HTML de synthèse

| Élément | Valeur |
|---|---|
| Fichier dépôt | [`docs/rapport-mission.html`](rapport-mission.html) (standalone, FR, émeraude KORI) |
| Copie artefact agent | `/opt/cursor/artifacts/rapport-mission-kori.html` |
| Contenu | URLs préprod, modules terminés/partiels/restants, PR #9/#11/#12/#17 (+ historiques), tip SHA, blocage `STAGING_*` + Basic Auth, captures `preprod-proof/*.png`, état SMTP/HTTPS/Docker CI |
| Tip référencé à la rédaction | `9a3ed00` (`origin/lot-01.2` après merge #17) — **pas** le SHA VPS (inconnu) |
| Règle | Aucun pourcentage inventé ; SHA VPS non affirmé |
