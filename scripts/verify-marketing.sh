#!/usr/bin/env bash
# LOOP 10 — vérification du site commercial (routes, SEO, Pest marketing, e2e ciblé).
set -euo pipefail
cd "$(dirname "$0")/.."

# Portable : ripgrep si présent, sinon grep (CI GitHub Actions n'a pas rg).
search() {
  local pattern="$1" file="$2"
  if command -v rg >/dev/null 2>&1; then
    rg -q -- "$pattern" "$file"
  else
    grep -qE -- "$pattern" "$file"
  fi
}

echo "▶ LOOP 10 — verify-marketing"

echo "  · Fichiers socle marketing"
test -f app/Modules/Marketing/public-routes.php
test -f app/Modules/Marketing/platform-routes.php
test -f resources/js/Layouts/MarketingLayout.vue
test -f resources/js/Pages/Marketing/Site/Home.vue
test -f scripts/verify-marketing.sh

echo "  · Tokens émeraude conservés"
search '#0[Ff]766[Ee]|brand-700' resources/css/app.css
search 'Plus Jakarta Sans' resources/css/app.css

echo "  · Routes publiques déclarées"
search "Route::get\('/'" app/Modules/Marketing/public-routes.php
for path in fonctionnalites tarifs solutions integrations materiel demo a-propos contact faq souscription robots.txt sitemap.xml; do
  search "$path" app/Modules/Marketing/public-routes.php
done

echo "  · CMS Super Admin /super-admin/site"
search "prefix\('site'\)" app/Modules/Marketing/platform-routes.php
search "platform.site" resources/js/Layouts/PlatformLayout.vue
for path in accueil pages faq seo contacts demandes-demo medias; do
  search "$path" app/Modules/Marketing/platform-routes.php
done
test -f resources/js/Pages/Platform/Site/Home.vue

echo "  · kori:platform-admin sans auto-élévation publique"
search 'kori:platform-admin' app/Modules/Platform/Console/MakePlatformAdmin.php
search "Aucune interface web ne permet de s'auto-promouvoir" app/Modules/Platform/Console/MakePlatformAdmin.php
search '\-\-force' app/Modules/Platform/Console/MakePlatformAdmin.php

echo "  · Rate limits ouverture publique (R-MKT-09)"
search 'marketing-leads' app/Modules/Marketing/Providers/MarketingServiceProvider.php
search 'marketing-subscribe-start' app/Modules/Marketing/public-routes.php
search 'throttle:marketing-subscribe' app/Modules/Marketing/public-routes.php
search 'APP_DEBUG=false' .env.staging.example
search 'kori-mailpit' docker-compose.staging.yml
test -f deploy/smoke-preprod-security.sh

echo "  · Pest Feature Marketing + Platform CMS"
php artisan test --compact tests/Feature/Marketing tests/Feature/Platform

echo "  · Build front (si node_modules présent)"
if [[ -d node_modules ]]; then
  npm run typecheck
else
  echo "  ! node_modules absent — typecheck ignoré"
fi

echo "  · Playwright marketing (si non skippé)"
if [[ "${SKIP_E2E:-0}" == "1" ]]; then
  echo "  ! SKIP_E2E=1 — Playwright ignoré"
elif [[ -d node_modules ]]; then
  npm run test:e2e -- --grep "@marketing"
else
  echo "  ! node_modules absent — e2e ignoré"
fi

echo -e "\033[32m✓ LOOP 10 : site commercial OK\033[0m"
