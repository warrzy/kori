#!/usr/bin/env bash
# Preuve d'envoi messagerie dans le projet Docker « kori » (Mailpit).
# À exécuter sur la machine qui héberge le stack (VPS recette ou Docker local staging).
# Aucun secret SMTP réel : bac à sable Mailpit uniquement (R-MSG-03).
set -euo pipefail

COMPOSE=(docker compose -p kori -f docker-compose.staging.yml)
TO="${MAIL_TEST_TO:-smtp-proof@kori.test}"

echo "▶ verify-mail-docker (projet kori)"

if ! command -v docker >/dev/null 2>&1; then
  echo "✗ docker introuvable — exécuter sur le VPS / host Docker." >&2
  exit 1
fi

echo "  · Conteneurs"
"${COMPOSE[@]}" ps

echo "  · Commandes Artisan"
"${COMPOSE[@]}" exec -T kori-app php artisan list --raw | grep -E '^kori:mail:(configure|test|diagnose)'

echo "  · Diagnostic"
"${COMPOSE[@]}" exec -T kori-app php artisan kori:mail:diagnose

echo "  · Config Mailpit (sandbox) + test d'envoi"
"${COMPOSE[@]}" exec -T kori-app php artisan kori:mail:configure \
  --provider=mailpit --host=kori-mailpit --port=1025 --encryption=none \
  --from-address=no-reply@kori.app --from-name='KORI CAISSE' \
  --enabled=1 --sandbox=1 --force

"${COMPOSE[@]}" exec -T kori-app php artisan kori:mail:test --send --to="$TO" --force

echo "  · Attente worker / sync"
sleep 2

echo "  · Preuve journal mail_logs"
PROOF=$("${COMPOSE[@]}" exec -T kori-app php artisan tinker --execute="
\$n = \\App\\Modules\\Messaging\\Models\\MailLog::query()
  ->where('type', 'platform.smtp_test')
  ->where('recipient', '${TO}')
  ->whereIn('status', ['queued','sent'])
  ->latest('id')->count();
echo \$n;
")

PROOF=$(echo "$PROOF" | tr -d '[:space:]')
if [[ "${PROOF:-0}" -lt 1 ]]; then
  echo "✗ Aucun mail_logs platform.smtp_test pour ${TO}" >&2
  exit 1
fi
echo "  · mail_logs OK (count=${PROOF})"

echo "  · Preuve réception Mailpit (API interne)"
# Mailpit écoute HTTP 8025 dans le réseau Docker uniquement.
MAILPIT_JSON=$("${COMPOSE[@]}" exec -T kori-app php -r '
$ch = curl_init("http://kori-mailpit:8025/api/v1/messages?limit=20");
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
fwrite(STDERR, "HTTP $code\n");
echo $body ?: "";
')

if ! echo "$MAILPIT_JSON" | grep -q "Test d'envoi KORI CAISSE\|platform.smtp_test\|smtp-proof\|KORI CAISSE"; then
  echo "⚠ Mailpit API : contenu non trouvé dans les 20 derniers messages — vérifier manuellement :" >&2
  echo "  docker compose -p kori -f docker-compose.staging.yml exec kori-app curl -s http://kori-mailpit:8025/api/v1/messages" >&2
  echo "$MAILPIT_JSON" | head -c 800 >&2 || true
  # Journal app = preuve minimale d'émission ; réception Mailpit recommandée.
  echo "  · mail_logs présent — réception Mailpit à confirmer (API)."
else
  echo "  · Mailpit a reçu le message de test."
fi

echo -e "\033[32m✓ Preuve Docker messagerie : commandes OK + envoi journalisé\033[0m"
echo "  Ne pas déclarer SMTP Hostinger « OK » sans MAIL_ALLOW_REAL_SMTP + réception boîte réelle (LOT 13)."
