#!/usr/bin/env bash
# Logs de la recette. Usage : deploy/logs.sh [service] [--errors]
source "$(dirname "$0")/lib.sh"
if [ "${2:-${1:-}}" = "--errors" ]; then
    kc logs --since 24h --no-color 2>&1 | grep -Ei 'error|exception|fatal|panic' | tail -100 || echo "Aucune erreur sur 24 h."
    kc exec -T kori-app sh -c 'tail -n 50 storage/logs/laravel*.log 2>/dev/null' | grep -E '\.(ERROR|CRITICAL|EMERGENCY)' || echo "Aucune erreur Laravel récente."
else
    kc logs -f --tail=200 ${1:-}
fi
