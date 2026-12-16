#!/usr/bin/env bash
# =============================================================================
# KORI — désactiver HTTP Basic Auth sur le site public préprod (réversible)
# =============================================================================
# À lancer en root SSH sur le VPS (l'agent cloud n'a souvent pas de clé).
#
# Usage :
#   sudo bash deploy/disable-preprod-basic-auth.sh           # apply
#   sudo bash deploy/disable-preprod-basic-auth.sh apply
#   sudo bash deploy/disable-preprod-basic-auth.sh revert    # restaure dernier backup
#   sudo KORI_ROTATE_DEMO_PASSWORDS=1 bash deploy/disable-preprod-basic-auth.sh
#
# Effets (apply) :
#   - backup Nginx KORI uniquement (sites-available/enabled + conf.d map + htpasswd)
#   - vhost public SANS auth_basic (template dépôt)
#   - rotation du secret Basic Auth technique (invalide les anciens mots de passe)
#   - nginx -t puis reload (autres apps intactes)
#   - noindex / HSTS conservés
#   - optionnel : rotation KORI_DEMO_PASSWORD + hash comptes *@kori.test (pas de wipe DB)
#
# Ne touche PAS : autres vhosts, APP_KEY, volumes Docker, base kori (sauf MDP démo si demandé).
# =============================================================================
set -euo pipefail

ACTION="${1:-apply}"
DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
DIR="${KORI_DIR:-/var/www/kori}"
COMPOSE_FILE="docker-compose.staging.yml"
BASIC_USER="${KORI_PREPROD_BASIC_USER:-preprod}"
BASIC_FILE="/etc/nginx/.htpasswd-kori-preprod"
BASIC_SECRET_FILE="/root/.kori-preprod-basic-auth"
BACKUP_ROOT="/root/kori-nginx-backups"
STAMP="$(date +%Y%m%d-%H%M%S)"
SITE_AVAILABLE="/etc/nginx/sites-available/${DOMAIN}"
SITE_ENABLED="/etc/nginx/sites-enabled/${DOMAIN}"
MAP_CONF="/etc/nginx/conf.d/kori-preprod-map.conf"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
MARKER_FILE="/root/.kori-preprod-basic-auth-disable-last-backup"

log()  { printf '\033[36m[disable-basic-auth]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[disable-basic-auth] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }
have() { command -v "$1" >/dev/null 2>&1; }

rnd_alnum() {
  local n="$1" hex
  hex="$(openssl rand -hex "$(( (n + 1) / 2 ))")"
  printf '%s' "${hex:0:$n}"
}

[ "$(id -u)" -eq 0 ] || fail "à lancer en root (sudo bash deploy/disable-preprod-basic-auth.sh)"
[ -d "$DIR" ] || fail "dossier introuvable : $DIR"
have nginx || fail "nginx absent"
have curl || fail "curl absent"
have openssl || fail "openssl absent"

kc() {
  local release
  release="$(cat "$DIR/.release" 2>/dev/null || echo latest)"
  (cd "$DIR" && KORI_RELEASE="$release" docker compose -p kori -f "$COMPOSE_FILE" "$@")
}

env_get() {
  grep -E "^$1=" "$DIR/.env" 2>/dev/null | tail -1 | cut -d= -f2- | tr -d '"' || true
}

env_set() {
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

backup_kori_nginx() {
  local dest="${BACKUP_ROOT}/${STAMP}"
  log "Backup Nginx KORI → $dest"
  mkdir -p "$dest"
  [ -f "$SITE_AVAILABLE" ] && cp -a "$SITE_AVAILABLE" "$dest/"
  [ -L "$SITE_ENABLED" ] || [ -f "$SITE_ENABLED" ] && cp -a "$SITE_ENABLED" "$dest/sites-enabled-${DOMAIN}" 2>/dev/null || true
  [ -f "$MAP_CONF" ] && cp -a "$MAP_CONF" "$dest/"
  [ -f "$BASIC_FILE" ] && cp -a "$BASIC_FILE" "$dest/"
  [ -f "$BASIC_SECRET_FILE" ] && cp -a "$BASIC_SECRET_FILE" "$dest/"
  # Snapshot complet conf.d / sites pour revert sûr (fichiers KORI seulement déjà copiés ;
  # on archive aussi le vhost live tel quel).
  printf '%s\n' "$dest" > "$MARKER_FILE"
  chmod 600 "$MARKER_FILE"
  echo "$dest"
}

install_public_vhost() {
  local template="$SCRIPT_DIR/nginx/preprod.koricaisse.com.conf"
  local port map_src
  port="$(env_get KORI_HTTP_PORT)"
  port="${port:-${KORI_HTTP_PORT:-8080}}"
  [ -f "$template" ] || fail "template absent : $template — déployer d'abord le tip contenant ce script"
  map_src="$SCRIPT_DIR/nginx/kori-preprod-map.conf"
  [ -f "$map_src" ] && install -m 644 "$map_src" "$MAP_CONF"
  sed -e "s#127.0.0.1:8080#127.0.0.1:${port}#g" "$template" > "$SITE_AVAILABLE"
  # Garantir absence d'auth_basic sur le site (défense en profondeur).
  if grep -Eiq '^\s*auth_basic\s+' "$SITE_AVAILABLE"; then
    fail "auth_basic encore présent dans $SITE_AVAILABLE après génération — abandon"
  fi
  ln -sfn "$SITE_AVAILABLE" "$SITE_ENABLED"
}

rotate_technical_basic_secret() {
  log "Rotation secret Basic Auth technique (invalide les anciens MDP handoff)"
  if ! have htpasswd; then
    if have apt-get; then
      DEBIAN_FRONTEND=noninteractive apt-get install -y -qq apache2-utils >/dev/null
    else
      fail "htpasswd absent"
    fi
  fi
  local pass
  pass="$(rnd_alnum 24)"
  umask 077
  cat > "$BASIC_SECRET_FILE" <<EOF
# Secret technique préprod KORI — NON appliqué au site public
USER=${BASIC_USER}
PASSWORD=${pass}
DOMAIN=${DOMAIN}
UPDATED=${STAMP}
SITE_BASIC_AUTH=disabled
EOF
  chmod 600 "$BASIC_SECRET_FILE"
  htpasswd -bBc "$BASIC_FILE" "$BASIC_USER" "$pass" >/dev/null
  chmod 640 "$BASIC_FILE"
  chown root:www-data "$BASIC_FILE" 2>/dev/null || chown root:nginx "$BASIC_FILE" 2>/dev/null || true
}

rotate_demo_passwords_if_requested() {
  [ "${KORI_ROTATE_DEMO_PASSWORDS:-0}" = "1" ] || {
    log "Comptes démo : pas de rotation (KORI_ROTATE_DEMO_PASSWORDS=1 pour forcer)"
    return 0
  }
  [ -f "$DIR/.env" ] || fail ".env absent"
  local new_pass creds
  new_pass="$(rnd_alnum 8)-$(rnd_alnum 8)-$(rnd_alnum 8)"
  log "Rotation KORI_DEMO_PASSWORD + hash *@kori.test (sans wipe DB)"
  env_set KORI_DEMO_PASSWORD "$new_pass"
  kc exec -T kori-app php artisan tinker --execute="
\$p = config('kori.demo_password');
abort_if(!is_string(\$p) || \$p === '', 'KORI_DEMO_PASSWORD vide');
\$n = 0;
foreach (\\App\\Models\\User::query()->where('email', 'like', '%@kori.test')->cursor() as \$u) {
    \$u->forceFill(['password' => \$p])->save();
    \$n++;
}
echo \"updated=\$n\";
" >/tmp/kori-demo-rotate.out 2>/tmp/kori-demo-rotate.err || fail "rotation MDP démo échouée — voir /tmp/kori-demo-rotate.err"
  creds="$DIR/.recette-credentials"
  {
    echo "KORI — comptes de recette (fichier local, chmod 600, ne pas versionner)"
    echo "Accès public : https://${DOMAIN}/ (sans Basic Auth)"
    echo "Mot de passe commun : ${new_pass}"
    echo "proprietaire@kori.test  Propriétaire (Ouaga + Bobo)"
    echo "gestionnaire@kori.test  Gestionnaire"
    echo "caissier@kori.test      Caissier (CAISSE-01)"
    echo "caissier2@kori.test     Caissier (sans caisse)"
    echo "comptable@kori.test     Comptable"
    echo "bobo@kori.test          Propriétaire (Bobo-Dioulasso)"
    echo "UPDATED=${STAMP}"
  } > "$creds"
  chown kori:kori "$creds" 2>/dev/null || true
  chmod 600 "$creds"
  # Recreate app pour recharger env (volumes conservés)
  kc up -d --no-deps --force-recreate kori-app kori-worker kori-scheduler >/dev/null || true
  log "MDP démo rotaté → $creds (ne pas committer)"
}

smoke_public() {
  local base="https://${DOMAIN}" code
  log "Smoke public sans -u"
  code="$(curl -s -o /dev/null -w '%{http_code}' "${base}/")"
  [ "$code" = "200" ] || fail "/ → $code (attendu 200)"
  curl -fsSI "${base}/" | tr -d '\r' | grep -qi '^www-authenticate:' \
    && fail "WWW-Authenticate encore présent"
  curl -fsS -L "${base}/" | grep -qE 'Marketing\\?/Site\\?/Home' \
    || fail "Marketing/Site/Home introuvable sur /"
  curl -fsSI "${base}/" | tr -d '\r' | grep -qi 'x-robots-tag:.*noindex' \
    || fail "noindex manquant"
  log "✓ / → 200 Marketing/Site/Home (sans Basic Auth, noindex OK)"
}

do_apply() {
  local bak
  [ -f "$SCRIPT_DIR/nginx/preprod.koricaisse.com.conf" ] \
    || fail "tip trop ancien — git pull / deploy tip contenant deploy/nginx/preprod.koricaisse.com.conf sans auth_basic"
  bak="$(backup_kori_nginx)"
  install_public_vhost
  rotate_technical_basic_secret
  nginx -t || fail "nginx -t échoué — configs restaurables depuis $bak"
  systemctl reload nginx
  log "Nginx rechargé (gracieux) — autres apps intactes"
  rotate_demo_passwords_if_requested
  # Attendre un instant puis smoke
  sleep 1
  smoke_public
  log "Apply OK. Backup : $bak"
  log "Revert : sudo bash $SCRIPT_DIR/disable-preprod-basic-auth.sh revert"
}

do_revert() {
  local bak
  [ -f "$MARKER_FILE" ] || fail "aucun marqueur de backup ($MARKER_FILE)"
  bak="$(cat "$MARKER_FILE")"
  [ -d "$bak" ] || fail "backup introuvable : $bak"
  log "Revert depuis $bak"
  [ -f "$bak/${DOMAIN}" ] || [ -f "$bak/preprod.koricaisse.com.conf" ] \
    || [ -f "$SITE_AVAILABLE" ] || true
  if [ -f "${bak}/${DOMAIN}" ]; then
    cp -a "${bak}/${DOMAIN}" "$SITE_AVAILABLE"
  elif [ -f "${bak}/$(basename "$SITE_AVAILABLE")" ]; then
    cp -a "${bak}/$(basename "$SITE_AVAILABLE")" "$SITE_AVAILABLE"
  else
    # Fichier sauvegardé sous le nom du domaine
    local f
    f="$(find "$bak" -maxdepth 1 -type f -name "*${DOMAIN}*" ! -name 'sites-enabled-*' | head -1 || true)"
    [ -n "$f" ] || fail "vhost absent dans $bak"
    cp -a "$f" "$SITE_AVAILABLE"
  fi
  [ -f "${bak}/kori-preprod-map.conf" ] && cp -a "${bak}/kori-preprod-map.conf" "$MAP_CONF"
  [ -f "${bak}/.htpasswd-kori-preprod" ] && cp -a "${bak}/.htpasswd-kori-preprod" "$BASIC_FILE"
  [ -f "${bak}/.kori-preprod-basic-auth" ] && cp -a "${bak}/.kori-preprod-basic-auth" "$BASIC_SECRET_FILE"
  ln -sfn "$SITE_AVAILABLE" "$SITE_ENABLED"
  nginx -t || fail "nginx -t échoué après revert"
  systemctl reload nginx
  log "Revert OK — Basic Auth restauré tel qu'avant apply (si présent dans le backup)"
}

case "$ACTION" in
  apply)  do_apply ;;
  revert) do_revert ;;
  *) fail "usage : $0 [apply|revert]" ;;
esac
