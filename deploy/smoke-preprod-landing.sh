#!/usr/bin/env bash
# Smoke landing préprod — / sert Marketing/Site/Home SANS Basic Auth.
# Usage :
#   bash deploy/smoke-preprod-landing.sh
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"

log()  { printf '\033[36m[smoke-landing]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[smoke-landing] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }

log "Cible : $BASE/ (public, sans -u)"

code_noauth="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/")"
[ "$code_noauth" = 200 ] || fail "sans auth, / doit répondre 200 (reçu $code_noauth) — Basic Auth encore actif ?"

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT

# -L suit les redirects : guest / ne doit PAS aller vers /connexion.
http_code="$(curl -sS -L -o "$tmp" -w '%{http_code}' "$BASE/")"
[ "$http_code" = 200 ] || fail "/ doit répondre 200 (reçu $http_code)"

final_url="$(curl -sS -o /dev/null -w '%{url_effective}' -L "$BASE/")"
case "$final_url" in
  */connexion*) fail "/ ne doit pas rediriger vers /connexion (url finale : $final_url)" ;;
esac

grep -q 'data-page' "$tmp" || fail "réponse sans data-page Inertia"
# Inertia sérialise souvent en JSON échappé : Marketing\/Site\/Home
grep -qE 'Marketing\\?/Site\\?/Home' "$tmp" || fail "composant attendu Marketing/Site/Home introuvable"
grep -qi 'KORI CAISSE' "$tmp" || fail "marque KORI CAISSE absente"

# Pas de challenge Basic Auth
headers="$(curl -sSI "$BASE/" | tr -d '\r')"
echo "$headers" | grep -qi '^www-authenticate:' && fail "WWW-Authenticate encore présent (Basic Auth)"

log "✓ / → 200 + Marketing/Site/Home + KORI CAISSE (sans Basic Auth)"
log "Tous les smokes landing sont OK"
exit 0
