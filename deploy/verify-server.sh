#!/usr/bin/env bash
# Validation technique de la recette sur le VPS (LOOP 1 + 2 + 3 côté serveur).
# N'utilise que les bases kori_test et kori_e2e pour les réinitialisations ; la base « kori » n'est jamais remise à zéro.
# Usage : deploy/verify-server.sh [--quick]
source "$(dirname "$0")/lib.sh"
quick=0; [ "${1:-}" = "--quick" ] && quick=1
results=()
step() {
    local name="$1"; shift
    log "▶ $name"
    if "$@"; then results+=("✓ $name"); else results+=("✗ $name"); fi
}
in_app_test() { kc run --rm --no-deps -e APP_ENV=testing -e DB_DATABASE=kori_test kori-app "$@"; }

# Runtime Laravel (kc = fonction shell : pas de bash -c).
# Pas de tinker : sortie PsySH non-TTY peu fiable ; « about » affiche « Debug Mode … OFF ».
assert_app_debug_off() {
    local out
    out="$(kc exec -T kori-app php artisan about --only=environment 2>/dev/null | tr -d '\r' || true)"
    if echo "$out" | grep -qiE 'Debug Mode[[:space:].]*OFF'; then
        return 0
    fi
    log "Debug Mode attendu OFF — extrait :"
    echo "$out" | grep -iE 'Debug|Environment' || echo "(vide)"
    return 1
}
assert_internal_ports_unpublished() {
    local c ports
    for c in kori-mailpit kori-postgres kori-redis; do
        ports="$(docker port "$c" 2>/dev/null || true)"
        [ -z "$ports" ] || { log "$c publié: $ports"; return 1; }
    done
    return 0
}

step "Santé HTTP /up" wait_healthy
step "Conteneurs démarrés" bash -c "[ \"\$(docker compose -p kori -f $COMPOSE_FILE ps --status running -q | wc -l)\" -ge 6 ]"
step "Configuration Laravel" kc exec -T kori-app php artisan about --only=environment
step "APP_DEBUG désactivé (recette)" assert_app_debug_off
# Aucun bind hôte pour Mailpit / Postgres / Redis (réseau Docker uniquement).
step "Mailpit/Postgres/Redis non publiés" assert_internal_ports_unpublished
step "Migrations à jour (recette)" kc exec -T kori-app php artisan migrate:status

if [ "$quick" -eq 0 ]; then
    step "Syntaxe PHP" in_app_test sh -c 'find app database routes config -name "*.php" -print0 | xargs -0 -n1 php -l >/dev/null'
    step "Pint" in_app_test vendor/bin/pint --test
    step "PHPStan" in_app_test vendor/bin/phpstan analyse --memory-limit=1G --no-progress
    step "Migrations fresh/rollback (kori_test)" in_app_test sh -c 'php artisan migrate:fresh --force && php artisan migrate:rollback --force && php artisan migrate --force'
    step "Pest complet (kori_test)" in_app_test php artisan test --compact --display-warnings
    step "Réinitialisation e2e (kori_e2e)" kc --profile e2e run --rm kori-e2e-server php artisan kori:e2e-reset
    kc --profile e2e up -d kori-e2e-server
    step "Serveur e2e prêt (/up)" wait_e2e_healthy
    step "Isolation session e2e (HTTP, kori_e2e)" assert_e2e_session_isolation
    # step() masque le code de sortie (set -e) : on journalise les diagnostics ici.
    log "▶ Playwright desktop/tablette/mobile"
    if kc --profile e2e run --rm kori-playwright; then
        results+=("✓ Playwright desktop/tablette/mobile")
    else
        results+=("✗ Playwright desktop/tablette/mobile")
        log "Diagnostics Playwright (e2e, sans secrets) :"
        {
            kc --profile e2e logs --tail=120 --no-color kori-e2e-server 2>/dev/null || true
            find test-results -name error-context.md -exec sh -c 'echo "== $1"; cat "$1"' _ {} \; 2>/dev/null || true
        } | sed -E \
            -e 's/(password|passwd|token|secret|authorization)=[^[:space:]]+/\1=[masqué]/gi' \
            -e 's/(KORI_DEMO_PASSWORD|APP_KEY|DB_PASSWORD|REDIS_PASSWORD)=[^[:space:]]+/\1=[masqué]/g' \
            || true
        log "Artefacts : test-results/ playwright-report/ — relancer : bash deploy/verify-e2e.sh"
    fi
    kc --profile e2e stop kori-e2e-server >/dev/null; kc --profile e2e rm -f kori-e2e-server >/dev/null
fi
step "Aucune erreur Laravel/Docker (24 h)" bash -c "! docker compose -p kori -f $COMPOSE_FILE logs --since 24h --no-color kori-app kori-worker kori-nginx 2>&1 | grep -Eq '\\.(ERROR|CRITICAL)|PHP Fatal'"

echo; printf '%s\n' "${results[@]}"
printf '%s\n' "${results[@]}" | grep -q '^✗' && exit 1 || exit 0
