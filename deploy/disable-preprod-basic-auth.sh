#!/usr/bin/env bash
# =============================================================================
# KORI — désactiver HTTP Basic Auth sur le site public préprod (réversible)
# =============================================================================
# À lancer en root SSH sur le VPS (l'agent cloud n'a souvent pas de clé).
#
# Usage :
#   sudo bash deploy/disable-preprod-basic-auth.sh           # apply
#   sudo bash deploy/disable-preprod-basic-auth.sh apply
#   sudo bash deploy/disable-preprod-basic-auth.sh revert    # restaure backup pré-public
#   sudo KORI_ROTATE_DEMO_PASSWORDS=1 bash deploy/disable-preprod-basic-auth.sh
#
# Effets (apply) :
#   - backup Nginx KORI uniquement (sites-available/enabled + conf.d map + htpasswd)
#   - le marqueur de revert pointe vers le PREMIER backup encore avec Basic Auth
#     (re-apply n'écrase pas ce point de restauration)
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

php_single_quoted() {
  # Escape for PHP single-quoted string: \ and '
  local s="$1"
  s="${s//\\/\\\\}"
  s="${s//\'/\\\'}"
  printf "%s" "$s"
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

assert_regular_file() {
  local path="$1" label="${2:-$1}"
  [ -e "$path" ] || return 0
  [ -L "$path" ] && fail "$label est un lien symbolique — abandon (écriture root refusée)"
  [ -f "$path" ] || fail "$label n'est pas un fichier régulier"
}

env_get() {
  assert_regular_file "$DIR/.env" "$DIR/.env"
  grep -E "^$1=" "$DIR/.env" 2>/dev/null | tail -1 | cut -d= -f2- | tr -d '"' || true
}

# Écriture atomique sans suivre un symlink (refuse -L, puis mv sur inode régulier).
env_set() {
  local key="$1" val="$2" tmp dest="$DIR/.env"
  assert_regular_file "$dest" "$dest"
  [ -f "$dest" ] || fail ".env absent"
  tmp="$(mktemp "${dest}.XXXXXX")"
  if grep -qE "^${key}=" "$dest"; then
    sed -E "s|^${key}=.*|${key}=${val}|" "$dest" > "$tmp"
  else
    cat "$dest" > "$tmp"
    printf '\n%s=%s\n' "$key" "$val" >> "$tmp"
  fi
  # Re-check race : toujours un fichier régulier avant replace.
  assert_regular_file "$dest" "$dest"
  mv -f "$tmp" "$dest"
  chown --no-dereference kori:kori "$dest" 2>/dev/null || chown -h kori:kori "$dest" 2>/dev/null || chown kori:kori "$dest"
  chmod --no-dereference 600 "$dest" 2>/dev/null || chmod 600 "$dest"
}

require_http_port() {
  local port="$1"
  [[ "$port" =~ ^[0-9]+$ ]] || fail "KORI_HTTP_PORT invalide (non numérique) : refusé"
  [ "$port" -ge 1 ] && [ "$port" -le 65535 ] || fail "KORI_HTTP_PORT hors plage 1–65535 : $port"
  # Défense injection nginx : uniquement des chiffres (déjà vérifié).
  printf '%s' "$port"
}

vhost_has_basic_auth() {
  local f="$1"
  [ -f "$f" ] || return 1
  grep -Eq '^\s*auth_basic\s+' "$f"
}

# Backup KORI nginx. Le marqueur de revert ne change QUE si le vhost live
# a encore auth_basic (premier apply). Un re-apply crée un backup annexe
# mais conserve le point de restauration pré-public.
backup_kori_nginx() {
  local dest="${BACKUP_ROOT}/${STAMP}"
  local preserve_marker=0
  log "Backup Nginx KORI → $dest"
  mkdir -p "$dest"
  [ -f "$SITE_AVAILABLE" ] && cp -a "$SITE_AVAILABLE" "$dest/"
  { [ -L "$SITE_ENABLED" ] || [ -f "$SITE_ENABLED" ]; } && cp -a "$SITE_ENABLED" "$dest/sites-enabled-${DOMAIN}" 2>/dev/null || true
  [ -f "$MAP_CONF" ] && cp -a "$MAP_CONF" "$dest/"
  [ -f "$BASIC_FILE" ] && cp -a "$BASIC_FILE" "$dest/"
  [ -f "$BASIC_SECRET_FILE" ] && cp -a "$BASIC_SECRET_FILE" "$dest/"

  if [ -f "$MARKER_FILE" ]; then
    local prev
    prev="$(tr -d '[:space:]' < "$MARKER_FILE" || true)"
    if [ -n "$prev" ] && [ -d "$prev" ] && vhost_has_basic_auth "${prev}/${DOMAIN}"; then
      preserve_marker=1
      log "Marqueur revert conservé → $prev (Basic Auth d'origine)"
    fi
  fi

  if [ "$preserve_marker" -eq 0 ]; then
    if vhost_has_basic_auth "$SITE_AVAILABLE"; then
      printf '%s\n' "$dest" > "$MARKER_FILE"
      chmod 600 "$MARKER_FILE"
      log "Marqueur revert (pré-public) → $dest"
    elif [ ! -f "$MARKER_FILE" ]; then
      # Pas de Basic Auth live et pas de marqueur : enregistrer quand même.
      printf '%s\n' "$dest" > "$MARKER_FILE"
      chmod 600 "$MARKER_FILE"
      log "Marqueur revert (état courant, sans Basic Auth) → $dest"
    else
      log "Marqueur revert inchangé ($(cat "$MARKER_FILE"))"
    fi
  fi
  echo "$dest"
}

install_public_vhost() {
  local template="$SCRIPT_DIR/nginx/preprod.koricaisse.com.conf"
  local port map_src raw
  raw="$(env_get KORI_HTTP_PORT)"
  raw="${raw:-${KORI_HTTP_PORT:-8080}}"
  port="$(require_http_port "$raw")"
  [ -f "$template" ] || fail "template absent : $template — déployer d'abord le tip contenant ce script"
  map_src="$SCRIPT_DIR/nginx/kori-preprod-map.conf"
  [ -f "$map_src" ] && install -m 644 "$map_src" "$MAP_CONF"
  sed -e "s#127.0.0.1:8080#127.0.0.1:${port}#g" "$template" > "$SITE_AVAILABLE"
  if grep -Eiq '^\s*auth_basic\s+' "$SITE_AVAILABLE"; then
    fail "auth_basic encore présent dans $SITE_AVAILABLE après génération — abandon"
  fi
  # Vérifier que seul le port numérique a été injecté (pas d'include parasite).
  grep -Eq "server 127\.0\.0\.1:${port};" "$SITE_AVAILABLE" \
    || fail "upstream port inattendu après sed"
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
  assert_regular_file "$DIR/.env" "$DIR/.env"
  [ -f "$DIR/.env" ] || fail ".env absent"
  local new_pass creds php_pass out_log err_log creds_tmp
  new_pass="$(rnd_alnum 8)-$(rnd_alnum 8)-$(rnd_alnum 8)"
  php_pass="$(php_single_quoted "$new_pass")"
  out_log="$(mktemp)"
  err_log="$(mktemp)"
  log "Rotation KORI_DEMO_PASSWORD + hash *@kori.test (sans wipe DB)"
  env_set KORI_DEMO_PASSWORD "$new_pass"
  # Injecter le MDP en clair dans tinker (le conteneur peut encore avoir l'ancien env/cache).
  if ! kc exec -T kori-app php artisan tinker --execute="
\$p = '${php_pass}';
abort_if(\$p === '', 'mot de passe démo vide');
\$n = 0;
foreach (\\App\\Models\\User::query()->where('email', 'like', '%@kori.test')->cursor() as \$u) {
    \$u->forceFill(['password' => \$p])->save();
    \$n++;
}
echo \"updated=\$n\";
" >"$out_log" 2>"$err_log"; then
    rm -f "$out_log" "$err_log"
    fail "rotation MDP démo échouée"
  fi
  rm -f "$out_log" "$err_log"
  creds="$DIR/.recette-credentials"
  assert_regular_file "$creds" "$creds"
  creds_tmp="$(mktemp "${creds}.XXXXXX")"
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
  } > "$creds_tmp"
  assert_regular_file "$creds" "$creds"
  mv -f "$creds_tmp" "$creds"
  chown --no-dereference kori:kori "$creds" 2>/dev/null || chown -h kori:kori "$creds" 2>/dev/null || chown kori:kori "$creds"
  chmod --no-dereference 600 "$creds" 2>/dev/null || chmod 600 "$creds"
  # Recharger l'env dans les services (volumes conservés).
  kc up -d --no-deps --force-recreate kori-app kori-worker kori-scheduler >/dev/null || true
  kc exec -T kori-app php artisan config:clear >/dev/null 2>&1 || true
  log "MDP démo rotaté → $creds (ne pas committer)"
}

smoke_public() {
  local base="https://${DOMAIN}" code tmp headers
  log "Smoke public sans -u"
  code="$(curl -s -o /dev/null -w '%{http_code}' "${base}/")"
  [ "$code" = "200" ] || fail "/ → $code (attendu 200)"

  headers="$(mktemp)"
  tmp="$(mktemp)"
  # Pas de trap RETURN : sous bash + set -u le trap survivrait à la fonction
  # et réévaluerait des locals déjà détruites au return de do_apply.
  curl -fsSI "${base}/" | tr -d '\r' > "$headers"
  if grep -qi '^www-authenticate:' "$headers"; then
    rm -f "$headers" "$tmp"
    fail "WWW-Authenticate encore présent"
  fi
  if ! grep -qi 'x-robots-tag:.*noindex' "$headers"; then
    rm -f "$headers" "$tmp"
    fail "noindex manquant"
  fi

  # Écrire le corps puis greper (évite SIGPIPE sous pipefail).
  curl -fsS -L -o "$tmp" "${base}/"
  if ! grep -qE 'Marketing\\?/Site\\?/Home' "$tmp"; then
    rm -f "$headers" "$tmp"
    fail "Marketing/Site/Home introuvable sur /"
  fi
  rm -f "$headers" "$tmp"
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
  sleep 1
  smoke_public
  log "Apply OK. Backup session : $bak"
  log "Revert pointe vers : $(cat "$MARKER_FILE" 2>/dev/null || echo '?')"
  log "Revert : sudo bash $SCRIPT_DIR/disable-preprod-basic-auth.sh revert"
}

do_revert() {
  local bak
  [ -f "$MARKER_FILE" ] || fail "aucun marqueur de backup ($MARKER_FILE)"
  bak="$(tr -d '[:space:]' < "$MARKER_FILE")"
  [ -d "$bak" ] || fail "backup introuvable : $bak"
  log "Revert depuis $bak"
  if [ -f "${bak}/${DOMAIN}" ]; then
    cp -a "${bak}/${DOMAIN}" "$SITE_AVAILABLE"
  elif [ -f "${bak}/$(basename "$SITE_AVAILABLE")" ]; then
    cp -a "${bak}/$(basename "$SITE_AVAILABLE")" "$SITE_AVAILABLE"
  else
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
  log "Revert OK — état Nginx restauré depuis $bak"
}

case "$ACTION" in
  apply)  do_apply ;;
  revert) do_revert ;;
  *) fail "usage : $0 [apply|revert]" ;;
esac
