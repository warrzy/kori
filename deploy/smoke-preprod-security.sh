#!/usr/bin/env bash
# Smokes sécurité ouverture publique préprod (sans secrets, sans Basic Auth).
# Contrôle : APP_DEBUG non fuité, Mailpit/DB/Redis non exposés, noindex, auth guest.
# Exit : 0 OK · 2 Basic Auth encore actif · 1 échec.
# Usage : bash deploy/smoke-preprod-security.sh
set -euo pipefail

DOMAIN="${KORI_PREPROD_DOMAIN:-preprod.koricaisse.com}"
BASE="https://${DOMAIN}"

log()  { printf '\033[36m[smoke-security]\033[0m %s\n' "$*"; }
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

root_code="$(curl -s -o /dev/null -w '%{http_code}' "${BASE}/" || true)"
root_headers="$(curl -sSI "${BASE}/" 2>/dev/null | tr -d '\r' || true)"
if [ "$root_code" = "401" ] && echo "$root_headers" | grep -qi '^www-authenticate:'; then
  log "! Basic Auth encore actif — migration owner pending"
  exit 2
fi

check "HTTPS / public (200)" \
  bash -c "[ \"\$(curl -s -o /dev/null -w '%{http_code}' '${BASE}/')\" = 200 ]"

check "Pas de WWW-Authenticate" \
  bash -c "! curl -sSI '${BASE}/' | tr -d '\\r' | grep -qi '^www-authenticate:'"

check "X-Robots-Tag noindex" \
  bash -c "curl -sSI '${BASE}/' | tr -d '\\r' | grep -qi 'x-robots-tag:.*noindex'"

check "HSTS" \
  bash -c "curl -sSI '${BASE}/' | tr -d '\\r' | grep -qi 'strict-transport-security'"

# APP_DEBUG : une 404 ne doit pas exposer Ignition / stack / variables d'env.
tmp404="$(mktemp)"
trap 'rm -f "$tmp404"' EXIT
curl -sS -o "$tmp404" -w '' "${BASE}/route-audit-securite-inexistante" || true
check "404 sans fuite APP_DEBUG (Ignition/Whoops/stack)" \
  bash -c "! grep -qiE 'ignition|whoops|stack trace|APP_DEBUG|DB_PASSWORD|vendor/laravel/framework' '$tmp404'"

check "/super-admin guest → redirection connexion" \
  bash -c "code=\$(curl -s -o /dev/null -w '%{http_code}' '${BASE}/super-admin'); [ \"\$code\" = 302 ] || [ \"\$code\" = 301 ]"

# Ports typiques Mailpit / Postgres / Redis / nginx Docker : TCP doit échouer.
# (HTTPS curl → 000 même si le port est ouvert : services non-TLS — donc probe TCP.)
tcp_port_closed() {
  local host="$1" port="$2"
  python3 - "$host" "$port" <<'PY'
import socket, sys
host, port = sys.argv[1], int(sys.argv[2])
s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
s.settimeout(3)
try:
    s.connect((host, port))
except OSError:
    sys.exit(0)  # fermé / filtré
else:
    s.close()
    sys.exit(1)  # ouvert
PY
}
for port in 8025 1025 5432 6379 8080; do
  check "Port ${port} non exposé publiquement (TCP)" \
    tcp_port_closed "$DOMAIN" "$port"
done

# Mot de passe démo historique connu : ne doit plus ouvrir une session (préprod publique).
# 422/redirect avec erreur = OK ; 204/200 Inertia auth = FAIL.
login_tmp="$(mktemp)"
trap 'rm -f "$tmp404" "$login_tmp"' EXIT
python3 - "$BASE" "$login_tmp" <<'PY' || true
import re, sys, urllib.parse, urllib.request, http.cookiejar
base, out = sys.argv[1], sys.argv[2]
cj = http.cookiejar.CookieJar()
opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
html = opener.open(urllib.request.Request(base + '/connexion', headers={'User-Agent': 'kori-smoke-security'}), timeout=30).read().decode('utf-8', 'replace')
m = re.search(r'name="csrf-token" content="([^"]+)"', html)
token = m.group(1) if m else ''
xsrf = next((urllib.parse.unquote(c.value) for c in cj if c.name == 'XSRF-TOKEN'), '')
data = urllib.parse.urlencode({
    'email': 'proprietaire@kori.test',
    'password': 'Kori2026!',
    '_token': token,
}).encode()
req = urllib.request.Request(base + '/connexion', data=data, method='POST', headers={
    'User-Agent': 'kori-smoke-security',
    'Content-Type': 'application/x-www-form-urlencoded',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-XSRF-TOKEN': xsrf,
    'Referer': base + '/connexion',
})
try:
    resp = opener.open(req, timeout=30)
    body = resp.read().decode('utf-8', 'replace')
    open(out, 'w').write(f'OK {resp.status}\n{body[:500]}')
except urllib.error.HTTPError as e:
    body = e.read().decode('utf-8', 'replace')
    open(out, 'w').write(f'ERR {e.code}\n{body[:500]}')
except Exception as e:
    open(out, 'w').write(f'EXC {e}')
PY

check "MDP démo historique Kori2026! refusé" \
  bash -c "grep -qE 'ERR 422|identifiants ne correspondent|Trop de tentatives' '$login_tmp' && ! grep -qE '^OK 2|^OK 204' '$login_tmp'"

echo
if [ "$fail" -ne 0 ]; then
  log "Échec d'au moins un contrôle sécurité"
  exit 1
fi
log "Tous les smokes sécurité sont OK"
exit 0
