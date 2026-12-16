#!/usr/bin/env bash
# Smokes HTTPS préprod publics — sans HTTP Basic Auth.
# Exit codes :
#   0 = OK (public)
#   2 = Basic Auth encore actif (migration owner pending) — GHA traite comme skip
#   1 = échec réel
# Usage :
#   bash deploy/smoke-preprod-https.sh
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"

log()  { printf '\033[36m[smoke-preprod]\033[0m %s\n' "$*"; }
fail=0
check() {
  local name="$1"; shift
  if "$@"; then
    log "✓ $name"
  else
    log "✗ $name"
    fail=1
  fi
}

log "Cible : $BASE (sans Basic Auth)"

root_code="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/" || true)"
root_headers="$(curl -sSI "${BASE}/" 2>/dev/null | tr -d '\r' || true)"
if [ "$root_code" = "401" ] && echo "$root_headers" | grep -qi '^www-authenticate:'; then
  log "! Basic Auth encore actif sur / (401) — migration owner pending"
  log "  Sur le VPS : sudo bash deploy/disable-preprod-basic-auth.sh"
  exit 2
fi

check "HTTP → HTTPS (301/302)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: ${DOMAIN}' 'http://${DOMAIN}/connexion'); [ \"\$code\" = 301 ] || [ \"\$code\" = 302 ]"

check "HTTPS /up public (200)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' '${BASE}/up'); [ \"\$code\" = 200 ]"

check "HTTPS / public (200, pas 401)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' '${BASE}/'); [ \"\$code\" = 200 ]"

check "Pas de WWW-Authenticate sur /" \
  bash -c "! curl -sSI '${BASE}/' | tr -d '\\r' | grep -qi '^www-authenticate:'"

check "HSTS présent" \
  bash -c "curl -sSI '${BASE}/up' | tr -d '\\r' | grep -qi 'strict-transport-security'"

check "X-Robots-Tag noindex" \
  bash -c "curl -sSI '${BASE}/up' | tr -d '\\r' | grep -qi 'x-robots-tag:.*noindex'"

check "HTTPS /connexion (Inertia data-page)" \
  bash -c "curl -fsS '${BASE}/connexion' | grep -q 'data-page'"

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT
curl -fsS "${BASE}/connexion" -o "$tmp"
check "Pas de mixed content http:// dans /connexion" \
  bash -c "! grep -qE 'http://[^/]|src=\"http://|href=\"http://' '$tmp'"

echo
if [ "$fail" -ne 0 ]; then
  log "Échec d'au moins un smoke"
  exit 1
fi
log "Tous les smokes exécutés sont OK"
exit 0
