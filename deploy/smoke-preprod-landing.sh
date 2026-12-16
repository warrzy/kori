#!/usr/bin/env bash
# Smoke landing préprod — / sert Marketing/Site/Home SANS Basic Auth.
# Exit codes :
#   0 = OK
#   2 = Basic Auth encore actif (migration owner pending) — GHA traite comme skip
#   1 = échec réel
# Usage :
#   bash deploy/smoke-preprod-landing.sh
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"

log()  { printf '\033[36m[smoke-landing]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[smoke-landing] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }

log "Cible : $BASE/ (public, sans -u)"

code_noauth="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/")"
headers_noauth="$(curl -sSI "$BASE/" 2>/dev/null | tr -d '\r' || true)"
if [ "$code_noauth" = "401" ] && echo "$headers_noauth" | grep -qi '^www-authenticate:'; then
  log "! Basic Auth encore actif sur / (401) — migration owner pending"
  log "  Sur le VPS : sudo bash deploy/disable-preprod-basic-auth.sh"
  exit 2
fi

[ "$code_noauth" = 200 ] || fail "sans auth, / doit répondre 200 (reçu $code_noauth)"

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT

http_code="$(curl -sS -L -o "$tmp" -w '%{http_code}' "$BASE/")"
[ "$http_code" = 200 ] || fail "/ doit répondre 200 (reçu $http_code)"

final_url="$(curl -sS -o /dev/null -w '%{url_effective}' -L "$BASE/")"
case "$final_url" in
  */connexion*) fail "/ ne doit pas rediriger vers /connexion (url finale : $final_url)" ;;
esac

grep -q 'data-page' "$tmp" || fail "réponse sans data-page Inertia"
grep -qE 'Marketing\\?/Site\\?/Home' "$tmp" || fail "composant attendu Marketing/Site/Home introuvable"
grep -qi 'KORI CAISSE' "$tmp" || fail "marque KORI CAISSE absente"

headers="$(curl -sSI "$BASE/" | tr -d '\r')"
echo "$headers" | grep -qi '^www-authenticate:' && fail "WWW-Authenticate encore présent (Basic Auth)"

log "✓ / → 200 + Marketing/Site/Home + KORI CAISSE (sans Basic Auth)"
log "Tous les smokes landing sont OK"
exit 0
