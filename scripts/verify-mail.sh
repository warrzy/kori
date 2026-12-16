#!/usr/bin/env bash
# LOOP 07 — messagerie transactionnelle (SMTP sandbox, Mailpit, Pest Messaging).
# Aucun envoi SMTP externe : mailer array/log en Pest ; Mailpit en staging Docker.
set -euo pipefail
cd "$(dirname "$0")/.."

search() {
  local pattern="$1" file="$2"
  if command -v rg >/dev/null 2>&1; then
    rg -q -- "$pattern" "$file"
  else
    grep -qE -- "$pattern" "$file"
  fi
}

echo "▶ LOOP 07 — verify-mail"

echo "  · Module Messaging + gabarits"
test -f app/Modules/Messaging/Services/MailSettings.php
test -f app/Modules/Messaging/Services/MailConfigurator.php
test -f app/Modules/Messaging/Services/SmtpTester.php
test -f app/Modules/Messaging/Services/AdminMailNotifier.php
test -f app/Modules/Messaging/Models/MailLog.php
test -f app/Modules/Messaging/Console/ConfigureMailCommand.php
test -f app/Modules/Messaging/Console/TestMailCommand.php
test -f app/Modules/Messaging/Console/DiagnoseMailCommand.php
test -f app/Modules/Platform/Http/Controllers/EmailController.php
test -f resources/views/emails/layout.blade.php
test -f resources/views/emails/notification.blade.php
test -d resources/views/emails/types
test -f resources/js/Pages/Platform/Emails.vue
test -f resources/js/Pages/Company/MailLogs.vue

echo "  · Commandes Artisan enregistrées"
php artisan list --raw | grep -q '^kori:mail:configure'
php artisan list --raw | grep -q '^kori:mail:test'
php artisan list --raw | grep -q '^kori:mail:diagnose'

echo "  · Sandbox / Mailpit (recette)"
search 'MAIL_MAILER=mailpit' .env.staging.example
search 'MAIL_SANDBOX_MAILER=mailpit' .env.staging.example
search 'kori-mailpit|mailpit' docker-compose.staging.yml
search 'allow_real_smtp' config/kori.php

echo "  · Secrets hors git"
! search 'MAIL_PASSWORD=.+' .env.staging.example || {
  # Autorisé uniquement si valeur vide / placeholder sans secret réel
  if grep -qE '^MAIL_PASSWORD=.{8,}' .env.staging.example 2>/dev/null; then
    echo "✗ Mot de passe SMTP présent dans .env.staging.example" >&2
    exit 1
  fi
}
search "secret' => 'encrypted'" app/Modules/Platform/Models/PlatformSetting.php

echo "  · Règles R-MSG documentées"
search 'R-MSG-01' docs/REGLES.md
search 'R-MSG-03' docs/REGLES.md
search 'R-MSG-04' docs/REGLES.md
search 'R-MSG-06' docs/REGLES.md
search 'R-MSG-08' docs/REGLES.md

echo "  · Scénarios SC-MSG"
search 'SC-MSG-01' contracts/scenarios.json
search 'SC-MSG-06' contracts/scenarios.json
search 'SC-MSG-07' contracts/scenarios.json
search 'SC-MSG-08' contracts/scenarios.json

echo "  · Pest Feature Messaging (LOOP 07)"
php artisan test --compact tests/Feature/Messaging

echo -e "\033[32m✓ LOOP 07 : messagerie / SMTP sandbox OK\033[0m"
