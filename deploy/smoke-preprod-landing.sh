#!/usr/bin/env bash
# Smoke landing préprod — prouve que / sert Marketing/Site/Home (guest).
# Usage :
#   KORI_PREPROD_BASIC_PASS='…' bash deploy/smoke-preprod-landing.sh
#   KORI_PREPROD_BASIC_USER=preprod KORI_PREPROD_BASIC_PASS='…' bash deploy/smoke-preprod-landing.sh
#
# Sans Basic Auth : échec explicite (ne pas confondre avec Bearer /up).
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"
USER="${KORI_PREPROD_BASIC_USER:-preprod}"
PASS="${KORI_PREPROD_BASIC_PASS:-}"

log()  { printf '\033[36m[smoke-landing]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[smoke-landing] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }

[ -n "$PASS" ] || fail "KORI_PREPROD_BASIC_PASS requis (sur VPS : sudo cat /root/.kori-preprod-basic-auth)"

log "Cible : $BASE/ (Basic Auth user=$USER)"

code_noauth="$(curl -s -o /dev/null -w '%{http_code}' "$BASE/")"
[ "$code_noauth" = 401 ] || fail "sans auth, / doit répondre 401 (reçu $code_noauth)"

tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT

# -L suit les redirects : après deploy tip LOT 01.4, guest / ne doit PAS aller vers /connexion.
http_code="$(curl -sS -L -o "$tmp" -w '%{http_code}' -u "${USER}:${PASS}" "$BASE/")"
[ "$http_code" = 200 ] || fail "/ avec Basic Auth doit répondre 200 (reçu $http_code)"

# Pas de redirect vers connexion dans la chaîne finale.
final_url="$(curl -sS -o /dev/null -w '%{url_effective}' -L -u "${USER}:${PASS}" "$BASE/")"
case "$final_url" in
  */connexion*) fail "/ ne doit pas rediriger vers /connexion (url finale : $final_url)" ;;
esac

grep -q 'data-page' "$tmp" || fail "réponse sans data-page Inertia"
# Inertia sérialise souvent en JSON échappé : Marketing\/Site\/Home
grep -qE 'Marketing\\?/Site\\?/Home' "$tmp" || fail "composant attendu Marketing/Site/Home introuvable (tip landing non déployé ?)"
grep -qi 'KORI CAISSE' "$tmp" || fail "marque KORI CAISSE absente"

log "✓ / → 200 + Marketing/Site/Home + KORI CAISSE"
log "Tous les smokes landing sont OK"
exit 0
