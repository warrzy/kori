#!/usr/bin/env bash
# Smokes HTTPS préprod — exécutable depuis n'importe où (pas besoin de SSH).
# Usage :
#   bash deploy/smoke-preprod-https.sh
#   KORI_PREPROD_BASIC_USER=preprod KORI_PREPROD_BASIC_PASS='…' bash deploy/smoke-preprod-https.sh
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"
USER="${KORI_PREPROD_BASIC_USER:-preprod}"
PASS="${KORI_PREPROD_BASIC_PASS:-}"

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

log "Cible : $BASE"

check "HTTP → HTTPS (301/302)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: ${DOMAIN}' 'http://${DOMAIN}/connexion'); [ \"\$code\" = 301 ] || [ \"\$code\" = 302 ]"

check "HTTPS /up exige Basic Auth (401)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' '${BASE}/up'); [ \"\$code\" = 401 ]"

check "Bearer saute Basic Auth (/up → 200)" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' -H 'Authorization: Bearer smoke-token' '${BASE}/up'); [ \"\$code\" = 200 ]"

check "HSTS présent" \
  bash -c "curl -sSI -H 'Authorization: Bearer smoke' '${BASE}/up' | tr -d '\\r' | grep -qi 'strict-transport-security'"

check "X-Robots-Tag noindex" \
  bash -c "curl -sSI -H 'Authorization: Bearer smoke' '${BASE}/up' | tr -d '\\r' | grep -qi 'x-robots-tag:.*noindex'"

if [ -n "$PASS" ]; then
  check "Basic Auth /up (200)" \
    curl -fsS -o /dev/null -u "${USER}:${PASS}" "${BASE}/up"
  check "Basic Auth /connexion (Inertia data-page)" \
    bash -c "curl -fsS -u '${USER}:${PASS}' '${BASE}/connexion' | grep -q 'data-page'"
  check "Pas de mixed content http:// dans /connexion" \
    bash -c "! curl -fsS -u '${USER}:${PASS}' '${BASE}/connexion' | grep -qE 'http://[^/]|src=\"http://|href=\"http://'"
else
  log "! KORI_PREPROD_BASIC_PASS non défini — smokes authentifiés ignorés"
  log "  (sur le VPS : sudo cat /root/.kori-preprod-basic-auth)"
fi

echo
if [ "$fail" -ne 0 ]; then
  log "Échec d'au moins un smoke"
  exit 1
fi
log "Tous les smokes exécutés sont OK"
exit 0
