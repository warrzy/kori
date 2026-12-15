#!/usr/bin/env bash
# LOOP 9 — vérification UI/UX visuelle (tokens, lint front, typecheck, captures Playwright).
set -euo pipefail
cd "$(dirname "$0")/.."

echo "▶ LOOP 9 — verify-ui"

echo "  · Tokens CSS (émeraude / surface)"
rg -q '#0[Ff]766[Ee]|brand-700' resources/css/app.css
rg -q 'Plus Jakarta Sans' resources/css/app.css
rg -q 'bg-surface|#[Ff]8[Ff][Aa][Ff][Cc]|--color-surface' resources/css/app.css

echo "  · Dépendances UI"
test -d node_modules/@lucide/vue
test -d node_modules/@fontsource-variable/plus-jakarta-sans

echo "  · ESLint + Prettier + vue-tsc"
npm run lint
npm run format:check
npm run typecheck

echo "  · Vitest"
npm run test:unit

echo "  · Playwright UI (desktop + mobile si dispo)"
if [[ "${SKIP_E2E:-0}" == "1" ]]; then
  echo "  ! SKIP_E2E=1 — Playwright ignoré"
else
  npm run test:e2e -- --grep "@ui|Authentification|Tableau" || npm run test:e2e
fi

echo -e "\033[32m✓ LOOP 9 : UI/UX OK\033[0m"
