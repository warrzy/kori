#!/usr/bin/env bash
# Préprod HTTPS KORI CAISSE — Ubuntu 24.04, exécution root sur le VPS.
# Idempotent : peut être relancé sans écraser APP_KEY, volumes Docker ni autres apps.
#
# Usage (depuis le VPS) :
#   cd /var/www/kori
#   sudo bash deploy/setup-preprod-https.sh
#
# Variables optionnelles :
#   KORI_DIR                  (défaut /var/www/kori)
#   KORI_PREPROD_DOMAIN       (défaut preprod.koricaisse.com)
#   KORI_HTTP_PORT            (défaut lu dans .env, sinon 8080)
#   KORI_PREPROD_BASIC_USER   (défaut preprod) — secret technique hors site public
#   KORI_PREPROD_BASIC_PASS   (sinon généré / conservé hors git)
#   KORI_PREPROD_ROTATE_BASIC=1  force rotation du secret technique
#   KORI_CERTBOT_EMAIL        (défaut admin@koricaisse.com)
#   KORI_SKIP_CERTBOT=1       (nginx + .env seulement, sans Let's Encrypt)
#   KORI_SKIP_VERIFY=1        (pas de smoke HTTPS en fin de script)
#
# Accès public : le vhost n'applique PAS auth_basic sur les pages du site.
# Le fichier htpasswd est conservé/rotaté pour usage technique éventuel uniquement.
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
DIR="${KORI_DIR:-/var/www/kori}"
COMPOSE_FILE="docker-compose.staging.yml"
BASIC_USER="${KORI_PREPROD_BASIC_USER:-preprod}"
BASIC_FILE="/etc/nginx/.htpasswd-kori-preprod"
BASIC_SECRET_FILE="/root/.kori-preprod-basic-auth"
CERTBOT_EMAIL="${KORI_CERTBOT_EMAIL:-admin@koricaisse.com}"
BACKUP_ROOT="/root/kori-nginx-backups"
STAMP="$(date +%Y%m%d-%H%M%S)"
SITE_AVAILABLE="/etc/nginx/sites-available/${DOMAIN}"
SITE_ENABLED="/etc/nginx/sites-enabled/${DOMAIN}"
MAP_CONF="/etc/nginx/conf.d/kori-preprod-map.conf"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

log()  { printf '\033[36m[preprod-https]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[preprod-https] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }
have() { command -v "$1" >/dev/null 2>&1; }

[ "$(id -u)" -eq 0 ] || fail "à lancer en root (sudo bash deploy/setup-preprod-https.sh)"
[ -d "$DIR" ] || fail "dossier introuvable : $DIR"
[ -f "$DIR/.env" ] || fail ".env absent dans $DIR — bootstrap / deploy d'abord"
[ -f "$DIR/$COMPOSE_FILE" ] || fail "$COMPOSE_FILE introuvable"
have docker || fail "Docker absent"
docker compose version >/dev/null 2>&1 || fail "plugin docker compose absent"
have nginx || fail "Nginx hôte absent (requis pour le reverse proxy préprod)"
have curl || fail "curl absent"

# Ne jamais toucher aux autres projets Compose.
kc() {
  local release
  release="$(cat "$DIR/.release" 2>/dev/null || echo latest)"
  (cd "$DIR" && KORI_RELEASE="$release" docker compose -p kori -f "$COMPOSE_FILE" "$@")
}

env_get() {
  grep -E "^$1=" "$DIR/.env" | tail -1 | cut -d= -f2- | tr -d '"' || true
}

env_set() {
  # Met à jour ou ajoute une clé .env SANS toucher APP_KEY ni les autres secrets.
  local key="$1" val="$2" tmp
  tmp="$(mktemp)"
  if grep -qE "^${key}=" "$DIR/.env"; then
    sed -E "s|^${key}=.*|${key}=${val}|" "$DIR/.env" > "$tmp"
  else
    cat "$DIR/.env" > "$tmp"
    printf '\n%s=%s\n' "$key" "$val" >> "$tmp"
  fi
  cat "$tmp" > "$DIR/.env"
  rm -f "$tmp"
  chown kori:kori "$DIR/.env" 2>/dev/null || true
  chmod 600 "$DIR/.env"
}

# Générateur aléatoire sans Broken pipe sous pipefail (openssl, pas tr|head).
rnd_alnum() {
  local n="$1" hex
  hex="$(openssl rand -hex "$(( (n + 1) / 2 ))")"
  printf '%s' "${hex:0:$n}"
}

http_port() {
  local p
  p="$(env_get KORI_HTTP_PORT)"
  echo "${p:-${KORI_HTTP_PORT:-8080}}"
}

# ---------------------------------------------------------------------------
# 0. Contrôles isolation / santé locale
# ---------------------------------------------------------------------------
log "Contrôles préalables (projet docker kori uniquement)"
PORT="$(http_port)"
curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/up" \
  || fail "kori-nginx local http://127.0.0.1:${PORT}/up ≠ 200 — démarrer la stack kori d'abord"

# Postgres / Redis / Mailpit ne doivent PAS être publiés sur l'hôte.
if ss -tlnp 2>/dev/null | grep -E ':(5432|6379|8025|1025)\s' | grep -v '127.0.0.1' >/dev/null; then
  log "ATTENTION : un service écoute 5432/6379/8025/1025 hors localhost — vérifier qu'il ne s'agit pas de kori"
fi
kc ps --status running --services 2>/dev/null | grep -qx kori-mailpit || log "kori-mailpit non listé (ok si stack partielle)"

# ---------------------------------------------------------------------------
# 1. Backup configs Nginx (autres sites intacts)
# ---------------------------------------------------------------------------
log "Sauvegarde Nginx → ${BACKUP_ROOT}/${STAMP}"
mkdir -p "${BACKUP_ROOT}/${STAMP}"
cp -a /etc/nginx/nginx.conf "${BACKUP_ROOT}/${STAMP}/" 2>/dev/null || true
cp -a /etc/nginx/sites-available "${BACKUP_ROOT}/${STAMP}/" 2>/dev/null || true
cp -a /etc/nginx/sites-enabled "${BACKUP_ROOT}/${STAMP}/" 2>/dev/null || true
cp -a /etc/nginx/conf.d "${BACKUP_ROOT}/${STAMP}/" 2>/dev/null || true
[ -f "$BASIC_FILE" ] && cp -a "$BASIC_FILE" "${BACKUP_ROOT}/${STAMP}/"

# ---------------------------------------------------------------------------
# 2. Secret Basic Auth technique (hors site public) — rotation optionnelle
# ---------------------------------------------------------------------------
# Le site préprod est PUBLIC : auth_basic n'est PAS appliqué sur location /.
# On conserve / régénère htpasswd hors git pour un usage technique éventuel
# (ne doit jamais être réactivé sur les pages publiques par ce script).
# Priorité : KORI_PREPROD_BASIC_PASS > fichier existant > génération.
# Rotation : KORI_PREPROD_ROTATE_BASIC=1 (+ optionnellement nouveau PASS).
log "Secret Basic Auth technique (${BASIC_USER}) — non appliqué au vhost public"
if ! have htpasswd; then
  if have apt-get; then
    DEBIAN_FRONTEND=noninteractive apt-get install -y -qq apache2-utils >/dev/null
  else
    fail "htpasswd absent (paquet apache2-utils)"
  fi
fi

ROTATE="${KORI_PREPROD_ROTATE_BASIC:-0}"
BASIC_PASS=""
if [ -n "${KORI_PREPROD_BASIC_PASS:-}" ]; then
  BASIC_PASS="$KORI_PREPROD_BASIC_PASS"
  log "Mot de passe technique fourni via KORI_PREPROD_BASIC_PASS"
elif [ "$ROTATE" = "1" ]; then
  BASIC_PASS="$(rnd_alnum 24)"
  log "Rotation secret technique demandée (KORI_PREPROD_ROTATE_BASIC=1)"
elif [ -f "$BASIC_SECRET_FILE" ]; then
  BASIC_PASS="$(grep -E '^PASSWORD=' "$BASIC_SECRET_FILE" | cut -d= -f2-)"
  [ -n "$BASIC_PASS" ] || fail "PASSWORD vide dans $BASIC_SECRET_FILE"
  log "Mot de passe technique conservé ($BASIC_SECRET_FILE)"
elif [ -f "$BASIC_FILE" ]; then
  fail "htpasswd présent ($BASIC_FILE) sans $BASIC_SECRET_FILE — fournir KORI_PREPROD_BASIC_PASS ou KORI_PREPROD_ROTATE_BASIC=1"
else
  BASIC_PASS="$(rnd_alnum 24)"
  log "Mot de passe technique généré (première installation)"
fi

umask 077
cat > "$BASIC_SECRET_FILE" <<EOF
# Secret HTTP Basic Auth TECHNIQUE préprod KORI — chmod 600, ne pas versionner
# NON utilisé sur les pages publiques (landing, auth Laravel, assets).
USER=${BASIC_USER}
PASSWORD=${BASIC_PASS}
DOMAIN=${DOMAIN}
UPDATED=${STAMP}
SITE_BASIC_AUTH=disabled
EOF
chmod 600 "$BASIC_SECRET_FILE"

htpasswd -bBc "$BASIC_FILE" "$BASIC_USER" "$BASIC_PASS" >/dev/null
chmod 640 "$BASIC_FILE"
chown root:www-data "$BASIC_FILE" 2>/dev/null || chown root:nginx "$BASIC_FILE" 2>/dev/null || true
# ---------------------------------------------------------------------------
# 3. Map (compat) + vhost public sans Basic Auth
# ---------------------------------------------------------------------------
log "Installation map préprod (compat technique) + vhost public"
install -m 644 "$SCRIPT_DIR/nginx/kori-preprod-map.conf" "$MAP_CONF"

LE_LIVE="/etc/letsencrypt/live/${DOMAIN}"
HAVE_CERT=0
[ -f "${LE_LIVE}/fullchain.pem" ] && [ -f "${LE_LIVE}/privkey.pem" ] && HAVE_CERT=1

install_http_only_vhost() {
  cat > "$SITE_AVAILABLE" <<EOF
# Préprod KORI — phase HTTP (ACME). Généré ${STAMP}.
# Pas de auth_basic sur le site public.
upstream kori_preprod_upstream {
    server 127.0.0.1:${PORT};
    keepalive 8;
}
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    access_log /var/log/nginx/preprod.koricaisse.com.access.log;
    error_log  /var/log/nginx/preprod.koricaisse.com.error.log;
    client_max_body_size 12m;
    location ^~ /.well-known/acme-challenge/ {
        root /var/www/html;
        default_type "text/plain";
    }
    location / {
        proxy_http_version 1.1;
        proxy_set_header Connection "";
        proxy_set_header Host              \$host;
        proxy_set_header X-Real-IP         \$remote_addr;
        proxy_set_header X-Forwarded-For   \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_set_header X-Forwarded-Host  \$host;
        proxy_set_header X-Forwarded-Port  \$server_port;
        proxy_set_header Authorization \$http_authorization;
        proxy_pass http://kori_preprod_upstream;
        add_header X-Robots-Tag "noindex, nofollow" always;
    }
}
EOF
}

ensure_letsencrypt_ssl_snippets() {
  mkdir -p /etc/letsencrypt
  if [ ! -f /etc/letsencrypt/options-ssl-nginx.conf ]; then
    cat > /etc/letsencrypt/options-ssl-nginx.conf <<'SSL'
# Snippet minimal (équivalent recommandé Certbot) — créé par setup-preprod-https.sh
ssl_session_cache shared:le_nginx_SSL:10m;
ssl_session_timeout 1440m;
ssl_session_tickets off;
ssl_protocols TLSv1.2 TLSv1.3;
ssl_prefer_server_ciphers off;
SSL
  fi
  if [ ! -f /etc/letsencrypt/ssl-dhparams.pem ]; then
    # Génération longue : uniquement si absent (idempotent).
    log "Génération ssl-dhparams.pem (une fois)"
    openssl dhparam -out /etc/letsencrypt/ssl-dhparams.pem 2048
  fi
}

install_full_vhost() {
  ensure_letsencrypt_ssl_snippets
  # Adapte le template du dépôt au port réel.
  sed -e "s#127.0.0.1:8080#127.0.0.1:${PORT}#g" \
    "$SCRIPT_DIR/nginx/preprod.koricaisse.com.conf" > "$SITE_AVAILABLE"
}

mkdir -p /var/www/html
if [ "$HAVE_CERT" -eq 1 ]; then
  log "Certificat Let's Encrypt déjà présent — vhost HTTPS complet"
  install_full_vhost
else
  log "Pas encore de certificat — vhost HTTP (ACME + proxy)"
  install_http_only_vhost
fi

ln -sfn "$SITE_AVAILABLE" "$SITE_ENABLED"
# Éviter un conflit default qui capturerait le Host.
if [ -L /etc/nginx/sites-enabled/default ] || [ -f /etc/nginx/sites-enabled/default ]; then
  log "Site default Nginx laissé en place (autres apps) — notre server_name est dédié"
fi

nginx -t || fail "nginx -t échoué après écriture vhost"
systemctl reload nginx
log "Nginx rechargé (gracieux)"

# ---------------------------------------------------------------------------
# 4. Certbot Let's Encrypt
# ---------------------------------------------------------------------------
if [ "${KORI_SKIP_CERTBOT:-0}" != "1" ]; then
  if ! have certbot; then
    log "Installation certbot"
    DEBIAN_FRONTEND=noninteractive apt-get install -y -qq certbot >/dev/null
  fi
  if [ "$HAVE_CERT" -eq 0 ]; then
    log "Obtention certificat Let's Encrypt pour ${DOMAIN}"
    certbot certonly --webroot -w /var/www/html \
      -d "$DOMAIN" \
      --non-interactive --agree-tos -m "$CERTBOT_EMAIL" \
      --deploy-hook "systemctl reload nginx" \
      || fail "certbot certonly a échoué (DNS A ${DOMAIN} → ce VPS ? ports 80 ouverts ?)"
    HAVE_CERT=1
  else
    log "Certificat existant conservé (pas de régénération forcée)"
  fi
  install_full_vhost
  ln -sfn "$SITE_AVAILABLE" "$SITE_ENABLED"
  nginx -t || fail "nginx -t échoué après bascule HTTPS"
  systemctl reload nginx

  log "Dry-run renouvellement Certbot"
  certbot renew --dry-run || fail "certbot renew --dry-run en échec"
else
  log "KORI_SKIP_CERTBOT=1 — étape Let's Encrypt ignorée"
fi

# ---------------------------------------------------------------------------
# 5. Laravel / Docker staging (.env) — sans régénérer APP_KEY ni wipe volumes
# ---------------------------------------------------------------------------
log "Mise à jour .env préprod (APP_KEY inchangé)"
OLD_KEY="$(env_get APP_KEY)"
[ -n "$OLD_KEY" ] || fail "APP_KEY absent — abandon pour ne pas régénérer à l'aveugle"

env_set APP_URL "https://${DOMAIN}"
env_set APP_ENV staging
env_set APP_DEBUG false
env_set SESSION_SECURE_COOKIE true
env_set MAIL_MAILER mailpit
env_set MAILPIT_HOST kori-mailpit
env_set MAILPIT_PORT 1025
env_set SANCTUM_STATEFUL_DOMAINS "${DOMAIN},localhost,127.0.0.1"

NEW_KEY="$(env_get APP_KEY)"
[ "$OLD_KEY" = "$NEW_KEY" ] || fail "APP_KEY a changé de façon inattendue — arrêt"

log "Recréation des services applicatifs (volumes conservés)"
kc up -d --no-deps --force-recreate kori-app kori-worker kori-scheduler kori-nginx
# Attendre /up local
for _ in $(seq 1 30); do
  curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/up" && break
  sleep 2
done
curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/up" || fail "stack kori unhealthy après recreate"
kc exec -T kori-app php artisan optimize >/dev/null || true
kc exec -T kori-app php artisan config:clear >/dev/null || true
kc exec -T kori-app php artisan optimize >/dev/null || true

# ---------------------------------------------------------------------------
# 6. Comptes recette + Super Admin
# ---------------------------------------------------------------------------
CREDS="$DIR/.recette-credentials"
if [ -f "$CREDS" ]; then
  log "Comptes recette présents ($CREDS) — e-mails uniquement :"
  grep -E '@kori\.test|Accès' "$CREDS" | sed 's/Mot de passe.*/Mot de passe : [masqué]/' || true
else
  log "ATTENTION : $CREDS absent — vérifier le bootstrap / DemoSeeder"
fi

ADMIN_COUNT="$(kc exec -T kori-app php artisan tinker --execute="echo \\App\\Models\\User::query()->where('is_platform_admin', true)->count();" 2>/dev/null | tr -dc '0-9' || echo 0)"
if [ "${ADMIN_COUNT:-0}" = "0" ]; then
  log "Aucun Super Admin — lancez en interactif :"
  log "  cd $DIR && sudo -u kori docker compose -p kori -f $COMPOSE_FILE exec -it kori-app php artisan kori:platform-admin"
else
  log "Super Admin : ${ADMIN_COUNT} compte(s) plateforme détecté(s)"
fi

# ---------------------------------------------------------------------------
# 7. Smoke tests
# ---------------------------------------------------------------------------
if [ "${KORI_SKIP_VERIFY:-0}" != "1" ]; then
  log "Smoke tests"
  results=()
  check() {
    local name="$1"; shift
    if "$@"; then results+=("✓ $name"); log "✓ $name"; else results+=("✗ $name"); log "✗ $name"; fi
  }

  check "Local /up" curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/up"
  check "Local /connexion (Inertia)" bash -c "curl -fsS 'http://127.0.0.1:${PORT}/connexion' | grep -q 'data-page'"
  check "Pas de route /login publique" bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' 'http://127.0.0.1:${PORT}/login'); [ \"\$code\" = 404 ] || [ \"\$code\" = 302 ]"

  if [ "$HAVE_CERT" -eq 1 ]; then
    check "HTTPS /up public (200)" \
      curl -fsS -o /dev/null "https://${DOMAIN}/up"
    check "HTTPS / public (200)" \
      bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' 'https://${DOMAIN}/'); [ \"\$code\" = 200 ]"
    check "HTTPS redirect HTTP→HTTPS" \
      bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: ${DOMAIN}' 'http://127.0.0.1/'); [ \"\$code\" = 301 ] || [ \"\$code\" = 302 ]"
    check "HTTPS /connexion sans Basic Auth" \
      bash -c "curl -fsS 'https://${DOMAIN}/connexion' | grep -q 'data-page'"
    check "noindex X-Robots-Tag" \
      bash -c "curl -fsSI 'https://${DOMAIN}/connexion' | grep -qi 'x-robots-tag:.*noindex'"
    check "Pas de challenge WWW-Authenticate sur /" \
      bash -c "! curl -fsSI 'https://${DOMAIN}/' | grep -qi 'www-authenticate:'"
  fi

  echo
  printf '%s\n' "${results[@]}"
  printf '%s\n' "${results[@]}" | grep -q '^✗' && fail "au moins un smoke test a échoué"
fi

log "Terminé. URL publique : https://${DOMAIN}/"
log "Basic Auth site : DÉSACTIVÉ (secret technique : ${BASIC_SECRET_FILE})"
log "Backup Nginx : ${BACKUP_ROOT}/${STAMP}"
log "Rappel : verify-server complet → sudo -u kori bash $DIR/deploy/verify-server.sh"
