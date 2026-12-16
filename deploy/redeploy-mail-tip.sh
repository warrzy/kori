#!/usr/bin/env bash
# Redeploy tip lot-01.2 (ou REF) puis preuve commandes kori:mail dans le conteneur.
# Usage (VPS, utilisateur avec sudo docker kori) :
#   REF=lot-01.2 bash deploy/redeploy-mail-tip.sh
#   REF=<sha> bash deploy/redeploy-mail-tip.sh
set -euo pipefail
cd "$(dirname "$0")/.."
REF="${REF:-lot-01.2}"

echo "▶ Redeploy messagerie tip=${REF}"
bash deploy/deploy.sh "${REF}"

echo "▶ Vérification commandes dans kori-app"
docker compose -p kori -f docker-compose.staging.yml exec -T kori-app php artisan list --raw \
  | grep -E '^kori:mail:(configure|test|diagnose)'

echo "▶ Diagnostic"
docker compose -p kori -f docker-compose.staging.yml exec -T kori-app php artisan kori:mail:diagnose

echo "▶ Preuve Mailpit (sandbox)"
bash deploy/verify-mail-docker.sh

echo -e "\033[32m✓ Redeploy + commandes mail OK\033[0m"
echo "Hostinger réel : digitouch saisit le MDP via"
echo "  docker compose -p kori -f docker-compose.staging.yml exec -it kori-app php artisan kori:mail:configure --provider=hostinger"
echo "  puis allowlist + MAIL_ALLOW_REAL_SMTP=true uniquement pour destinataires autorisés."
echo "Voir docs store : docs/smtp-hostinger-ops.md"
