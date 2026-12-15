#!/usr/bin/env bash
# Playwright seul sur le VPS — base kori_e2e uniquement (jamais kori / kori_test).
# Indépendant de preprod.koricaisse.com / Basic Auth / HTTPS.
#
# Usage :
#   deploy/verify-e2e.sh
#   deploy/verify-e2e.sh --grep 'SC-01-02'
#   deploy/verify-e2e.sh --project desktop --grep 'connexion'
#   PLAYWRIGHT_ARGS='tests/e2e/auth.spec.ts --project=desktop' deploy/verify-e2e.sh
#
# Artefacts conservés en cas d'échec (sans secrets) :
#   test-results/  playwright-report/  storage/logs/e2e-verify-*.log
source "$(dirname "$0")/lib.sh"

grep_pat=""
project=""
extra_args=()
while [ $# -gt 0 ]; do
    case "$1" in
        --grep) grep_pat="${2:-}"; shift 2 ;;
        --project) project="${2:-}"; shift 2 ;;
        --) shift; extra_args+=("$@"); break ;;
        *) extra_args+=("$1"); shift ;;
    esac
done

stamp="$(date +%Y%m%d-%H%M%S)"
mkdir -p storage/logs test-results playwright-report
diag_log="storage/logs/e2e-verify-${stamp}.log"

# Journalise sans coller de secrets (.env, mots de passe, jetons).
safe_log() {
    # shellcheck disable=SC2001
    printf '%s\n' "$*" | sed -E \
        -e 's/(password|passwd|token|secret|authorization)=[^[:space:]]+/\1=[masqué]/gi' \
        -e 's/(KORI_DEMO_PASSWORD|APP_KEY|DB_PASSWORD|REDIS_PASSWORD)=[^[:space:]]+/\1=[masqué]/g' \
        | tee -a "$diag_log"
}

pw_args=()
[ -n "$grep_pat" ] && pw_args+=(--grep "$grep_pat")
[ -n "$project" ] && pw_args+=(--project "$project")
if [ ${#extra_args[@]} -gt 0 ]; then
    pw_args+=("${extra_args[@]}")
elif [ -n "${PLAYWRIGHT_ARGS:-}" ]; then
    # shellcheck disable=SC2206
    pw_args+=($PLAYWRIGHT_ARGS)
fi

log "▶ Réinitialisation e2e (kori_e2e uniquement)"
kc --profile e2e run --rm kori-e2e-server php artisan kori:e2e-reset

log "▶ Démarrage kori-e2e-server"
kc --profile e2e up -d kori-e2e-server
wait_e2e_healthy
assert_e2e_session_isolation || fail "préflight session e2e refusé (cookies Secure / APP_URL / base)"

pw_cmd='npm ci --no-audit --no-fund && npx playwright test --reporter=list,html'
if [ ${#pw_args[@]} -gt 0 ]; then
    # Évite l'injection : chaque argument est quoté pour le shell du conteneur.
    quoted=""
    for a in "${pw_args[@]}"; do
        quoted+=" $(printf '%q' "$a")"
    done
    pw_cmd+=" ${quoted}"
fi

log "▶ Playwright ${pw_args[*]:-(suite complète desktop/tablette/mobile)}"
set +e
kc --profile e2e run --rm --entrypoint bash kori-playwright -lc "$pw_cmd"
rc=$?
set -e

if [ "$rc" -ne 0 ]; then
    safe_log "Playwright en échec (exit $rc) — diagnostics sans secrets"
    {
        echo "=== kori-e2e-server (tail) ==="
        kc --profile e2e logs --tail=120 --no-color kori-e2e-server 2>/dev/null || true
        echo "=== error-context.md ==="
        find test-results -name error-context.md -print -exec cat {} \; 2>/dev/null || true
    } | sed -E \
        -e 's/(password|passwd|token|secret|authorization)=[^[:space:]]+/\1=[masqué]/gi' \
        -e 's/(KORI_DEMO_PASSWORD|APP_KEY|DB_PASSWORD|REDIS_PASSWORD)=[^[:space:]]+/\1=[masqué]/g' \
        | tee -a "$diag_log"
    log "Artefacts : test-results/ playwright-report/ $diag_log"
fi

kc --profile e2e stop kori-e2e-server >/dev/null
kc --profile e2e rm -f kori-e2e-server >/dev/null

[ "$rc" -eq 0 ] && log "✓ Playwright e2e OK" || fail "Playwright e2e en échec (voir $diag_log)"
exit "$rc"
