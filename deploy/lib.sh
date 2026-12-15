#!/usr/bin/env bash
# Fonctions communes aux scripts de recette KORI (exécutés SUR le VPS, dans /var/www/kori).
set -euo pipefail
KORI_DIR="${KORI_DIR:-/var/www/kori}"
COMPOSE_FILE="docker-compose.staging.yml"
RELEASE_FILE="$KORI_DIR/.release"          # SHA actuellement déployé
RELEASES_LOG="$KORI_DIR/.releases"         # historique : date SHA
BACKUP_DIR="$KORI_DIR/backups"
cd "$KORI_DIR"

log()  { printf '\033[36m[kori %s]\033[0m %s\n' "$(date +%H:%M:%S)" "$*"; }
fail() { printf '\033[31m[kori] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }

current_release() { cat "$RELEASE_FILE" 2>/dev/null || echo "latest"; }

# docker compose limité au projet « kori » : n'agit jamais sur d'autres conteneurs.
kc() { KORI_RELEASE="${KORI_RELEASE:-$(current_release)}" docker compose -p kori -f "$COMPOSE_FILE" "$@"; }

env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"'; }

http_port() { env_value KORI_HTTP_PORT || echo 8080; }

wait_healthy() {
    local port; port="$(http_port)"
    for _ in $(seq 1 30); do
        curl -fsS -o /dev/null "http://127.0.0.1:${port}/up" && return 0
        sleep 2
    done
    return 1
}

# Attend que kori-e2e-server réponde sur /up (réseau Docker interne, HTTP).
wait_e2e_healthy() {
    local i
    for i in $(seq 1 40); do
        if kc --profile e2e exec -T kori-e2e-server \
            php -r "exit(@file_get_contents('http://127.0.0.1:8000/up')===false?1:0);" \
            >/dev/null 2>&1; then
            return 0
        fi
        sleep 2
    done
    log "kori-e2e-server n'a pas répondu sur /up"
    kc --profile e2e logs --tail=80 --no-color kori-e2e-server 2>/dev/null || true
    return 1
}
