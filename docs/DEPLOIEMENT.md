# Déploiement et recette KORI (VPS)

Le VPS est l'**environnement de développement et de recette**. Tout lot y est
déployé et vérifié (`make verify-server`) avant sa validation technique.

## 1. Principes de sécurité

- KORI est un **projet Docker Compose isolé** nommé `kori` : réseau `kori-net`,
  volumes `kori_*`, conteneurs `kori-*`, utilisateur système `kori`, dossier `/var/www/kori`.
  Les scripts n'agissent que via `docker compose -p kori` : aucune autre application n'est touchée.
- **Rien n'est installé sur l'hôte** par les scripts (Docker doit être présent).
- **PostgreSQL et Redis ne sont pas exposés** (aucun port publié). Nginx KORI n'écoute
  que sur `127.0.0.1:<port>` : la recette n'est pas publique.
- Secrets générés aléatoirement **sur le serveur** dans `/var/www/kori/.env` (chmod 600),
  jamais versionnés. Les comptes de recette ont un mot de passe aléatoire
  (`KORI_DEMO_PASSWORD`), consigné dans `/var/www/kori/.recette-credentials` (chmod 600).
- Seules les bases `kori_test` et `kori_e2e` sont réinitialisées automatiquement.
  La base `kori` (recette) n'est **jamais** remise à zéro ; elle est sauvegardée avant chaque migration.
- Aucun force push ; `main` reçoit uniquement les versions validées.

## 2. Architecture du serveur

```
Internet ──X (rien d'exposé par KORI)
Poste de Warren ──ssh -L 8080:127.0.0.1:8080──► VPS
                                                 └─ 127.0.0.1:8080 kori-nginx (assets de la release)
                                                        └─ kori-app (PHP-FPM 8.3, Laravel)
                                                 kori-worker      queue:work (Redis)
                                                 kori-scheduler   schedule:work
                                                 kori-postgres    16 — bases kori, kori_test, kori_e2e
                                                 kori-redis       7 — sessions, cache, files (mot de passe)
                                                 kori-mailpit     SMTP bac à sable (aucun port publié)
                                                 profil e2e : kori-e2e-server (base kori_e2e) + kori-playwright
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
# 0. Code à jour (après merge PR #2)
git fetch origin
git checkout lot-01.2
git pull origin lot-01.2

# Option A — script idempotent (recommandé Windows)
.\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2 -WhatIf   # plan seul
.\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2           # audit → bootstrap si besoin → deploy → verify (+ rollback auto)

# Accès UI + comptes
.\scripts\kori.ps1 tunnel -Target root@147.79.118.212 -Port 8080   # http://localhost:8080
ssh root@147.79.118.212 "sudo -u kori cat /var/www/kori/.recette-credentials"

# Option B — étapes manuelles
"root@147.79.118.212" | Out-File -Encoding ascii -NoNewline deploy\target.local
.\scripts\kori.ps1 server-audit
.\scripts\kori.ps1 server-bootstrap -Ref lot-01.2
.\scripts\kori.ps1 verify-server
```

Prérequis serveur : Docker Engine + plugin `docker compose`, `git`, `curl`, accès sortant
à GitHub, Packagist, npm et Docker Hub (vérifiés par l'audit). Si Docker est absent,
`bootstrap.sh` s'arrête sans rien installer.

**Isolation** : n’agir que via `docker compose -p kori`. Ne jamais redémarrer/supprimer les
conteneurs d’autres apps (NABA TRANS / RESTO / WAGESSE, etc.). Pas de reboot serveur.
Pas de `migrate:fresh` sur la base `kori` de recette.

## 4. Accès à la recette

**Tunnel SSH (recommandé, rien d'exposé)** :

```powershell
.\scripts\kori.ps1 tunnel          # puis http://localhost:8080
```

Comptes : voir `/var/www/kori/.recette-credentials` sur le serveur
(`ssh root@VPS cat /var/www/kori/.recette-credentials`).

**Depuis un téléphone**, deux options sans exposition publique des comptes :
1. **Tailscale** (réseau privé, applications iOS/Android) : installer Tailscale sur le VPS et
   le téléphone, puis publier la recette dans le réseau privé (`tailscale serve 8080`).
2. **Domaine + HTTPS** (`https://recette.koricaisse.com` si configuré) via le reverse proxy
   existant, Let's Encrypt et authentification HTTP en amont (ou Cloudflare Access).

Ne jamais publier directement le port KORI, Postgres, Redis ou Mailpit sur Internet.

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
checkout du SHA → build des images → migrations → redémarrage des services →
`php artisan optimize` → contrôle `/up`. En cas d'échec du contrôle, **retour automatique**
à la release précédente.

## 6. Déploiement automatique (GitHub Actions)

`.github/workflows/deploy-staging.yml` déploie chaque commit d'une branche `lot-*`
dont la CI est verte, ou à la demande (onglet Actions, avec option de validation complète).
Il reste inactif tant que ces secrets (Settings → Secrets → Actions, environnement `recette`) manquent :

| Secret | Valeur |
|---|---|
| `STAGING_HOST` | `147.79.118.212` |
| `STAGING_USER` | utilisateur SSH (idéalement un utilisateur de déploiement dédié, sudo limité à `sudo -u kori`) |
| `STAGING_SSH_KEY` | clé privée **dédiée** (générée pour l'occasion, ajoutée à `authorized_keys` du serveur) |
| `STAGING_KNOWN_HOSTS` | sortie de `ssh-keyscan -t ed25519 147.79.118.212` |

Sans ces secrets, le workflow **ne déploie pas** (notice + succès no-op). Le déploiement
**production** n’existe pas dans ce workflow : validation humaine obligatoire avant toute
prod / merge `main` (LOT 13).

Déploiement manuel Actions : *Actions → Déploiement recette → Run workflow* avec `ref=lot-01.2`
et `verify=true` une fois les secrets en place.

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
