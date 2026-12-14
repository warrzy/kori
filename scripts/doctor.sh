#!/usr/bin/env bash
# Diagnostic de l'environnement KORI (make doctor).
set -u
ok=0; ko=0
pass() { printf '  \033[32m✓\033[0m %s\n' "$1"; ok=$((ok+1)); }
fail() { printf '  \033[31m✗\033[0m %s\n' "$1"; ko=$((ko+1)); }
warn() { printf '  \033[33m!\033[0m %s\n' "$1"; }

version_ge() { [ "$(printf '%s\n%s\n' "$2" "$1" | sort -V | head -1)" = "$2" ]; }

echo "Outils"
if command -v php >/dev/null; then
    v=$(php -r 'echo PHP_VERSION;'); version_ge "$v" 8.3.0 && pass "PHP $v" || fail "PHP $v (8.3 minimum)"
    for ext in pdo_pgsql intl mbstring bcmath zip; do
        php -m | grep -qi "^$ext$" && pass "extension $ext" || { [ "$ext" = bcmath ] && warn "extension $ext absente (facultative)" || fail "extension $ext manquante"; }
    done
else fail "PHP introuvable"; fi
command -v composer >/dev/null && pass "$(composer --version 2>/dev/null | head -1)" || fail "Composer introuvable"
if command -v node >/dev/null; then
    v=$(node -v | tr -d v); version_ge "$v" 20.19.0 && pass "Node $v" || fail "Node $v (20.19 minimum)"
else fail "Node introuvable"; fi
command -v psql >/dev/null && pass "$(psql --version)" || warn "client psql absent (facultatif)"
command -v docker >/dev/null && { docker info >/dev/null 2>&1 && pass "Docker opérationnel" || warn "Docker installé mais démon inaccessible"; } || warn "Docker absent (facultatif en local)"

echo "Projet"
[ -f .env ] && pass ".env présent" || fail ".env absent (make setup)"
[ -f .env.e2e ] && pass ".env.e2e présent" || warn ".env.e2e absent (make setup)"
[ -d vendor ] && pass "dépendances PHP installées" || fail "vendor/ absent (composer install)"
[ -d node_modules ] && pass "dépendances JS installées" || fail "node_modules/ absent (npm install)"

echo "Réseau"
for host in repo.packagist.org registry.npmjs.org; do
    if curl -sS -o /dev/null --max-time 8 "https://$host" 2>/dev/null; then pass "$host joignable"; else fail "$host injoignable"; fi
done

echo "Base de données"
if [ -d vendor ] && [ -f .env ]; then
    php artisan db:show --json >/dev/null 2>&1 && pass "connexion à la base de développement" || fail "connexion PostgreSQL impossible (voir .env)"
    DB_DATABASE=kori_test php artisan db:show --json >/dev/null 2>&1 && pass "base de test kori_test" || fail "base kori_test inaccessible"
    php artisan db:show --json --env=e2e >/dev/null 2>&1 && pass "base e2e kori_e2e" || warn "base kori_e2e inaccessible"
else
    warn "vérification de la base ignorée (dépendances ou .env manquants)"
fi

echo
echo "$ok vérification(s) réussie(s), $ko échec(s)."
[ "$ko" -eq 0 ]
