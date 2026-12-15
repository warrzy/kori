#!/usr/bin/env bash
# Première installation de la recette KORI sur le VPS. À lancer en root, une seule fois.
# - N'installe RIEN sur le système hôte (Docker doit déjà être présent).
# - Ne touche à aucun autre projet : utilisateur, dossier, réseau, volumes et conteneurs dédiés « kori ».
# Usage : sudo bash deploy/bootstrap.sh   (ou via .\scripts\kori.ps1 server-bootstrap)
set -euo pipefail
REPO="${KORI_REPO:-https://github.com/warrzy/kori.git}"
BRANCH="${KORI_BRANCH:-lot-01.2}"
DIR="${KORI_DIR:-/var/www/kori}"
USER_NAME="kori"
log()  { printf '\033[36m[bootstrap]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[bootstrap] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || fail "à lancer en root"
command -v docker >/dev/null || fail "Docker absent : installer Docker Engine + le plugin compose, puis relancer (aucune installation automatique pour protéger le serveur)"
docker compose version >/dev/null 2>&1 || fail "plugin « docker compose » absent"
command -v git >/dev/null || fail "git absent"

# 1. Utilisateur système dédié, membre du groupe docker.
if ! id "$USER_NAME" >/dev/null 2>&1; then
    log "Création de l'utilisateur système $USER_NAME"
    useradd --system --create-home --home-dir /home/kori --shell /bin/bash "$USER_NAME"
fi
usermod -aG docker "$USER_NAME"

# 2. Dépôt (jamais d'écrasement d'un dossier existant non KORI).
if [ -d "$DIR/.git" ]; then
    log "Dépôt déjà présent dans $DIR"
elif [ -e "$DIR" ] && [ -n "$(ls -A "$DIR" 2>/dev/null)" ]; then
    fail "$DIR existe et n'est pas un dépôt KORI : rien n'a été modifié"
else
    mkdir -p "$DIR"; chown "$USER_NAME:$USER_NAME" "$DIR"
    log "Clonage de $REPO ($BRANCH)"
    sudo -u "$USER_NAME" git clone --branch "$BRANCH" "$REPO" "$DIR"
fi
chown -R "$USER_NAME:$USER_NAME" "$DIR"

# 3. Port HTTP local libre (Nginx KORI n'écoute que sur 127.0.0.1).
port="${KORI_HTTP_PORT:-}"
if [ -z "$port" ]; then
    for p in 8080 8081 8090 8180 18080; do ss -tln | grep -q ":$p " || { port=$p; break; }; done
fi
[ -n "$port" ] || fail "aucun port libre parmi 8080 8081 8090 8180 18080 : définir KORI_HTTP_PORT"

# 4. .env avec secrets aléatoires (créé une seule fois, jamais écrasé).
# rnd() : openssl sans pipe vers head — évite SIGPIPE/Broken pipe sous `set -o pipefail`
# (l'ancien `tr </dev/urandom | head -c` sortait en 141).
if [ ! -f "$DIR/.env" ]; then
    log "Génération de .env (secrets aléatoires)"
    rnd() {
        local n="$1" hex
        hex="$(openssl rand -hex "$(( (n + 1) / 2 ))")"
        printf '%s' "${hex:0:$n}"
    }
    demo_password="$(rnd 6)-$(rnd 6)-$(rnd 6)"
    app_key="$(openssl rand -base64 32 | tr -d '\n')"
    sed -e "s#^APP_KEY=.*#APP_KEY=base64:${app_key}#" \
        -e "s#^DB_PASSWORD=.*#DB_PASSWORD=$(rnd 32)#" \
        -e "s#^REDIS_PASSWORD=.*#REDIS_PASSWORD=$(rnd 32)#" \
        -e "s#^KORI_DEMO_PASSWORD=.*#KORI_DEMO_PASSWORD=$demo_password#" \
        -e "s#^KORI_HTTP_PORT=.*#KORI_HTTP_PORT=$port#" \
        -e "s#^APP_URL=.*#APP_URL=http://localhost:$port#" \
        "$DIR/.env.staging.example" > "$DIR/.env"
    chown "$USER_NAME:$USER_NAME" "$DIR/.env"; chmod 600 "$DIR/.env"
fi

# 5. Premier déploiement (sauvegarde, build, migrations, contrôle de santé).
sudo -u "$USER_NAME" -H bash "$DIR/deploy/deploy.sh" "$BRANCH"

# 6. Données de démonstration UNIQUEMENT dans la base de recette isolée, si elle est vide.
cd "$DIR"
companies="$(sudo -u "$USER_NAME" docker compose -p kori -f docker-compose.staging.yml exec -T kori-postgres psql -U kori -d kori -tAc 'select count(*) from companies')"
if [ "${companies//[[:space:]]/}" = "0" ]; then
    log "Création des comptes de recette"
    sudo -u "$USER_NAME" docker compose -p kori -f docker-compose.staging.yml exec -T kori-app php artisan db:seed --class=DemoSeeder --force
fi

creds="$DIR/.recette-credentials"
{
    echo "KORI — comptes de recette (fichier local, chmod 600, ne pas versionner)"
    echo "Accès : tunnel SSH  ssh -N -L $port:127.0.0.1:$port root@<IP_VPS>  puis http://localhost:$port"
    echo "Mot de passe commun : $(grep '^KORI_DEMO_PASSWORD=' "$DIR/.env" | cut -d= -f2-)"
    echo "proprietaire@kori.test  Propriétaire (Ouaga + Bobo)"
    echo "gestionnaire@kori.test  Gestionnaire"
    echo "caissier@kori.test      Caissier (CAISSE-01)"
    echo "caissier2@kori.test     Caissier (sans caisse)"
    echo "comptable@kori.test     Comptable"
    echo "bobo@kori.test          Propriétaire (Bobo-Dioulasso)"
} > "$creds"
chown "$USER_NAME:$USER_NAME" "$creds"; chmod 600 "$creds"

log "Installation terminée. Port local : $port. Comptes : $creds"
sudo -u "$USER_NAME" bash "$DIR/deploy/status.sh" || true
