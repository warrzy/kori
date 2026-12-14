#!/usr/bin/env bash
# LOOP 1 — vérification rapide sur les fichiers modifiés, avec correction automatique.
set -euo pipefail

changed() {
    { git diff --name-only --diff-filter=ACMR HEAD 2>/dev/null || true; git ls-files --others --exclude-standard; } | sort -u | grep -E "$1" || true
}

php_files=$(changed '\.php$')
front_files=$(changed '^(resources/js|tests/e2e)/.*\.(ts|vue)$')

step() { printf '\n\033[36m▶ %s\033[0m\n' "$1"; }

if [ -n "$php_files" ]; then
    step "PHP : syntaxe"
    for f in $php_files; do [ -f "$f" ] && php -l "$f" >/dev/null; done
    step "PHP : formatage (Pint, correction automatique)"
    vendor/bin/pint $php_files
    step "PHP : analyse statique (PHPStan, fichiers modifiés)"
    app_files=$(echo "$php_files" | grep -E '^(app|database|routes)/' || true)
    [ -n "$app_files" ] && vendor/bin/phpstan analyse --memory-limit=1G --no-progress $app_files
    step "PHP : tests ciblés (Pest --dirty)"
    php artisan test --dirty --compact
fi

if [ -n "$front_files" ]; then
    step "Front : formatage (Prettier, correction automatique)"
    npx prettier --write $front_files >/dev/null
    step "Front : ESLint (correction automatique)"
    npx eslint --fix $front_files
    step "Front : typage (vue-tsc)"
    npx vue-tsc --noEmit
    step "Front : tests unitaires (Vitest)"
    npx vitest run --changed HEAD --passWithNoTests
fi

[ -z "$php_files$front_files" ] && echo "Aucun fichier modifié."
printf '\n\033[32m✓ LOOP 1 terminée\033[0m\n'
