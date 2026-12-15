#!/usr/bin/env bash
# Non-régression : générateur de secrets de bootstrap.sh sous pipefail (Broken pipe).
# Usage : bash deploy/test-bootstrap-rnd.sh
set -euo pipefail

rnd() {
  local n="$1" hex
  hex="$(openssl rand -hex "$(( (n + 1) / 2 ))")"
  printf '%s' "${hex:0:$n}"
}

fail=0
for n in 6 18 32; do
  out="$(rnd "$n")"
  if [ "${#out}" -ne "$n" ]; then
    echo "FAIL longueur : attendu $n, obtenu ${#out}" >&2
    fail=1
  fi
  if ! [[ "$out" =~ ^[0-9a-f]+$ ]]; then
    echo "FAIL charset : $out" >&2
    fail=1
  fi
done

# Ancien motif (doit échouer avec 141) — documente la cause racine.
set +e
( tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 32 ) >/dev/null 2>&1
old_ec=$?
set -e
if [ "$old_ec" -eq 141 ] || [ "$old_ec" -ne 0 ]; then
  echo "OK cause racine reproduite : ancien tr|head exit=$old_ec"
else
  echo "WARN : ancien motif n'a pas échoué (exit=$old_ec) — environnement atypique"
fi

app_key="$(openssl rand -base64 32 | tr -d '\n')"
[ "${#app_key}" -ge 40 ] || { echo "FAIL APP_KEY trop court" >&2; fail=1; }

if [ "$fail" -eq 0 ]; then
  echo "OK deploy/test-bootstrap-rnd.sh"
  exit 0
fi
echo "FAIL deploy/test-bootstrap-rnd.sh" >&2
exit 1
