# Déploiement et recette KORI (VPS)

Le VPS est l'**environnement de développement et de recette**. Tout lot y est
déployé et vérifié (`make verify-server`) avant sa validation technique.

## 1. Principes de sécurité

- KORI est un **projet Docker Compose isolé** nommé `kori` : réseau `kori-net`,
  volumes `kori_*`, conteneurs `kori-*`, utilisateur système `kori`, dossier `/var/www/kori`.
  Les scripts n'agissent que via `docker compose -p kori` : aucune autre application n'est touchée.
- **Rien n'est installé sur l'hôte** par les scripts de bootstrap/deploy applicatifs
  (Docker doit être présent). Le script **préprod HTTPS** configure uniquement Nginx hôte
  + Certbot pour `preprod.koricaisse.com` (autres vhosts inchangés).
- **PostgreSQL, Redis et Mailpit ne sont pas exposés** (aucun port publié). Le Nginx
  du conteneur `kori-nginx` n'écoute que sur `127.0.0.1:<port>`.
- Secrets générés aléatoirement **sur le serveur** dans `/var/www/kori/.env` (chmod 600),
  jamais versionnés. Les comptes de recette ont un mot de passe aléatoire
  (`KORI_DEMO_PASSWORD`), consigné dans `/var/www/kori/.recette-credentials` (chmod 600).
  `APP_KEY` n'est **jamais** régénéré par les scripts de mise à jour.
- Seules les bases `kori_test` et `kori_e2e` sont réinitialisées automatiquement.
  La base `kori` (recette) n'est **jamais** remise à zéro ; elle est sauvegardée avant chaque migration.
- Aucun force push ; `main` reçoit uniquement les versions validées. Pas de LOT 02 / pas de prod ici.

## 2. Architecture du serveur

```
Internet ──HTTPS──► Nginx hôte (preprod.koricaisse.com)
                      Basic Auth (sauf Authorization: Bearer)
                      Let's Encrypt + redirect HTTP→HTTPS
                      X-Robots-Tag: noindex
                         │ proxy_pass 127.0.0.1:8080
                         ▼
Poste ──ssh -L 8080:127.0.0.1:8080──► VPS ─ 127.0.0.1:8080 kori-nginx
                                              └─ kori-app (PHP-FPM 8.3, Laravel)
                                       kori-worker / kori-scheduler
                                       kori-postgres (non publié) · kori-redis (non publié)
                                       kori-mailpit (SMTP bac à sable, non publié)
                                       profil e2e : kori-e2e-server + kori-playwright
```


| Élément | Emplacement |
|---|---|
| Code (clone Git, révision détachée) | `/var/www/kori` |
| Configuration | `/var/www/kori/.env` (600) |
| Release déployée / historique | `.release` / `.releases` |
| Sauvegardes | `/var/www/kori/backups/kori-AAAAMMJJ-HHMMSS-<sha>-<libellé>.sql.gz` (20 conservées) |
| Images | `kori-app:<sha>`, `kori-web:<sha>` (conservées pour le retour arrière) |
| Fichiers Compose | `docker-compose.staging.yml`, `docker/staging/*` |

## 3. Première installation

Depuis ton poste (Linux/macOS : `make` ; Windows : `.\scripts\kori.ps1`) :

```powershell
# Option A — script idempotent (recommandé Windows) : audit → bootstrap → deploy → verify + rollback
.\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2

# Option B — étapes manuelles
"root@147.79.118.212" | Out-File -Encoding ascii -NoNewline deploy\target.local
.\scripts\kori.ps1 server-audit
.\scripts\kori.ps1 server-bootstrap -Ref lot-01.2
.\scripts\kori.ps1 verify-server
```

Prérequis serveur : Docker Engine + plugin `docker compose`, `git`, `curl`, accès sortant
à GitHub, Packagist, npm, **ECR public** (`public.ecr.aws`, miroir des images library) et
Docker Hub (Mailpit `axllent/*` uniquement ; vérifiés par l'audit). Si Docker est absent,
`bootstrap.sh` s'arrête sans rien installer.

Images infra (`postgres`, `redis`) et bases du `Dockerfile` staging passent par le miroir
ECR public ; `deploy.sh` réessaie les pulls en cas de rate-limit (`toomanyrequests`).

**Isolation** : n’agir que via `docker compose -p kori`. Ne jamais redémarrer/supprimer les
conteneurs d’autres apps (NABA TRANS / RESTO / WAGESSE, etc.). Pas de reboot serveur.
Pas de `migrate:fresh` sur la base `kori` de recette.

## 4. Accès à la recette

### 4.1 Tunnel SSH (dev)

```powershell
.\scripts\kori.ps1 tunnel          # puis http://localhost:8080
```

Comptes applicatifs : `/var/www/kori/.recette-credentials`
(`ssh root@VPS 'sudo -u kori cat /var/www/kori/.recette-credentials'` — ne pas journaliser les mots de passe).

Route de connexion réelle : **`/connexion`** (pas `/login`).

### 4.2 Préprod HTTPS (`https://preprod.koricaisse.com`)

DNS A `preprod` → IP du VPS déjà en place. Script **idempotent** (root, Ubuntu 24.04) :

```bash
# Sur le VPS, après déploiement du SHA contenant le script :
cd /var/www/kori
sudo bash deploy/setup-preprod-https.sh
# Depuis le poste (si KORI_SSH défini) :
#   make setup-preprod-https
#   .\scripts\kori.ps1 setup-preprod-https
```

Effets : backup Nginx → vhost dédié (ne touche pas tme-machinery / wendyam-finance) →
proxy `127.0.0.1:8080` → Certbot Let's Encrypt + dry-run renew → **site public sans Basic Auth**
→ `noindex` → `.env` (`APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`,
Mailpit) **sans** régénérer `APP_KEY` → recreate des services `kori-*` **sans** wipe des volumes.

Un secret Basic Auth technique peut exister dans `/root/.kori-preprod-basic-auth` (hors git) :
il **n'est pas** appliqué aux pages publiques. Pour retirer un ancien challenge 401 encore
actif sur le live : `sudo bash deploy/disable-preprod-basic-auth.sh` (réversible).

Smokes publics (sans SSH, **sans** `-u`) :

```bash
make smoke-preprod-https
# Landing guest — attendu : 200 + Marketing/Site/Home (pas de WWW-Authenticate)
make smoke-preprod-landing
# Sécurité publique : APP_DEBUG non fuité, ports Mailpit/DB/Redis fermés, MDP démo historique refusé
make smoke-preprod-security
```

Super Admin absent :  
`sudo -u kori docker compose -p kori -f docker-compose.staging.yml exec -it kori-app php artisan kori:platform-admin`

Ne jamais publier directement le port KORI, Postgres, Redis ou Mailpit sur Internet.
Rotation MDP démo (owner SSH, optionnel) : `sudo KORI_ROTATE_DEMO_PASSWORDS=1 bash deploy/disable-preprod-basic-auth.sh`.

## 5. Déploiements suivants

| Action | Linux/macOS | Windows |
|---|---|---|
| Déployer une branche ou un SHA | `make deploy-staging REF=lot-01` | `.\scripts\kori.ps1 deploy-staging -Ref lot-01` |
| Valider sur le serveur | `make verify-server` | `.\scripts\kori.ps1 verify-server` |
| État | `make status` | `.\scripts\kori.ps1 status` |
| Logs (suivi) | `make logs SERVICE=kori-app` | `.\scripts\kori.ps1 logs -Service kori-app` |
| Erreurs des 24 h | `make logs ERRORS=1` | `.\scripts\kori.ps1 logs -Errors` |
| Sauvegarde | `make backup` | `.\scripts\kori.ps1 backup` |
| Retour arrière (code) | `make rollback` | `.\scripts\kori.ps1 rollback` |
| Retour arrière (code + base) | `make rollback WITH_DB=1` | `.\scripts\kori.ps1 rollback -WithDb` |

`deploy/deploy.sh` enchaîne : verrou → `git fetch` → **sauvegarde** de `kori` →
checkout du SHA → build des images → pull/up infra avec retries → migrations →
redémarrage des services → `php artisan optimize` → contrôle `/up`. En cas d'échec
du contrôle, **retour automatique** à la release précédente.

## 6. Déploiement automatique (GitHub Actions)

`.github/workflows/deploy-staging.yml` déploie chaque commit d'une branche `lot-*`
dont la CI est verte (`workflow_run`), ou à la demande (onglet Actions).
Chaîne : **backup → deploy SHA → migrations → `/up` → verify-server → smokes HTTPS / landing /connexion**.
Anti double-déploiement : concurrency GitHub `deploy-staging` + verrou `flock` `.deploy.lock` sur le VPS.
Basic Auth site **désactivé** ; smokes HTTPS/landing publics sans credentials.
Secrets uniquement via l'environnement GitHub `recette` (jamais exposés aux PR non fiables).
Production : **hors scope** (LOT 13, validation humaine).

### Intervention propriétaire unique

Procédure **à faire une seule fois** (root sur le VPS). Le script est idempotent et n'agit
que sur KORI (`kori-deploy`, sudoers dédié, `/var/www/kori`) — aucune autre app du VPS.

```bash
# Sur le VPS, après un checkout contenant le script :
cd /var/www/kori
sudo bash deploy/setup-github-deploy.sh
# Optionnel : forcer l'IP affichée / régénérer la clé
# sudo KORI_DEPLOY_HOST=147.79.118.212 KORI_ROTATE_DEPLOY_KEY=1 bash deploy/setup-github-deploy.sh
```

Le script :

1. Crée l'utilisateur système **`kori-deploy`** (hors groupe `docker`).
2. Génère une clé ed25519 dédiée et l'ajoute à `authorized_keys`
   (`KORI_ROTATE_DEPLOY_KEY=1` régénère **et révoque** l'ancienne clé).
3. Installe des wrappers **root-owned** `/usr/local/lib/kori/gha-{deploy,verify}.sh`
   et un sudoers **restreint** : uniquement ces wrappers en tant que `kori`
   — **pas** de `NOPASSWD: ALL`, **pas** de sudo root, **pas** d'`env_keep` sensible.
4. Affiche `ssh-keyscan` (`STAGING_KNOWN_HOSTS`) — **échec = arrêt** (pas de secret factice).

**Trust** : la clé GHA permet deploy/verify du projet `kori` (utilisateur app + docker `-p kori`).
Elle ne donne **pas** root. `setup-preprod-https.sh` reste une action propriétaire
(`sudo bash …` en SSH root), jamais via Actions.

Ensuite, dans **GitHub → Settings → Environments → `recette`**, créer les secrets :

| Secret | Source |
|---|---|
| `STAGING_HOST` | IP/FQDN du VPS (affiché par le script) |
| `STAGING_USER` | `kori-deploy` |
| `STAGING_SSH_KEY` | clé **privée** affichée (jamais committer) |
| `STAGING_KNOWN_HOSTS` | sortie `ssh-keyscan` affichée |
| `STAGING_PREPROD_URL` | optionnel — `https://preprod.koricaisse.com` (smokes publics) |
| `STAGING_BASIC_*` | obsolètes — Basic Auth site désactivé |

Sans les quatre secrets SSH, le workflow **ne déploie pas** (notice + succès no-op).
Ne jamais coller ces valeurs dans une issue, une PR ou le dépôt.

Déploiement manuel Actions : *Actions → Déploiement recette → Run workflow* avec `ref=lot-01.2`,
`verify=true`. L'option `setup_preprod_https` est **refusée** volontairement (pas de sudo root
via `kori-deploy`) : bascule HTTPS = `sudo bash /var/www/kori/deploy/setup-preprod-https.sh` sur le VPS.

## 7. Sauvegarde et restauration manuelles

```bash
sudo -u kori bash deploy/backup.sh avant-intervention
gunzip -c backups/<fichier>.sql.gz | docker compose -p kori -f docker-compose.staging.yml exec -T kori-postgres psql -U kori -d kori
```

## 8. Dépannage

| Symptôme | Vérification |
|---|---|
| `/up` en échec | `make logs SERVICE=kori-app`, puis `docker compose -p kori -f docker-compose.staging.yml ps` |
| Erreur 500 | `make logs ERRORS=1` (logs Laravel `storage/logs` + stderr) |
| Migrations | `docker compose -p kori ... exec kori-app php artisan migrate:status` |
| Port occupé | modifier `KORI_HTTP_PORT` dans `.env`, puis `make deploy-staging` |
| Playwright VPS rouge | Relancer **uniquement** e2e (voir ci-dessous). Causes fréquentes : cookies HTTPS hérités (corrigé via `SESSION_SECURE_COOKIE=false` sur `kori-e2e-server`), `/dev/shm` trop petit (corrigé via `shm_size: 1gb`), serveur e2e pas prêt |

### Relancer Playwright seul (VPS, bases `kori_e2e` uniquement)

```bash
# Suite complète (préflight session.secure=false + artefacts si échec)
cd /var/www/kori
sudo -u kori -H bash deploy/verify-e2e.sh

# Un seul scénario / un projet
sudo -u kori -H bash deploy/verify-e2e.sh --project desktop --grep 'SC-01-02'
# Depuis le poste : make verify-e2e-vps GREP='SC-01-02' PROJECT=desktop
```

Puis validation complète : `sudo -u kori -H bash deploy/verify-server.sh`
