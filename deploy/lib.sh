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


# Refuse de lancer Playwright si l'e2e hérite encore des cookies Secure / mauvaise base / mauvaise URL.
# Artisan tinker (pas php -r) : config() exige le bootstrap Laravel.
assert_e2e_session_isolation() {
    local raw
    raw="$(kc --profile e2e exec -T kori-e2e-server php artisan tinker --execute='echo json_encode([
        "db" => (string) config("database.connections.".config("database.default").".database"),
        "url" => (string) config("app.url"),
        "secure" => (bool) config("session.secure"),
        "domain" => config("session.domain"),
        "driver" => (string) config("session.driver"),
    ], JSON_UNESCAPED_SLASHES);' 2>/dev/null | tr -d '\r' | grep -E '^\{' | tail -n1)" || true
    if [ -z "$raw" ]; then
        log "Préflight e2e : impossible de lire la config (artisan tinker)"
        return 1
    fi
    log "Préflight e2e : $raw"
    echo "$raw" | grep -q '"db":"kori_e2e"' || { log "base e2e attendue kori_e2e"; return 1; }
    echo "$raw" | grep -q '"url":"http://kori-e2e-server:8000"' || { log "APP_URL e2e incorrect"; return 1; }
    echo "$raw" | grep -q '"secure":false' || {
        log "session.secure=true sur HTTP e2e : cookies Secure non envoyés → login reste sur /connexion"
        return 1
    }
    return 0
}
