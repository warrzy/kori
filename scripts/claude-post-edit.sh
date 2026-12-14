#!/usr/bin/env bash
# Hook Claude Code (PostToolUse sur Edit/Write) : LOOP 1 instantanée sur le fichier modifié.
# Formate le fichier et signale les erreurs de syntaxe / lint sans bloquer l'édition.
set -u
file=$(python3 -c 'import json,sys; d=json.load(sys.stdin); print(d.get("tool_input",{}).get("file_path",""))' 2>/dev/null)
[ -z "$file" ] || [ ! -f "$file" ] && exit 0
cd "$(dirname "$0")/.."

case "$file" in
    *.php)
        php -l "$file" >/dev/null || { echo "Erreur de syntaxe PHP dans $file" >&2; exit 2; }
        [ -x vendor/bin/pint ] && vendor/bin/pint "$file" >/dev/null 2>&1
        ;;
    *.ts|*.vue)
        npx --no-install prettier --write "$file" >/dev/null 2>&1
        npx --no-install eslint --fix "$file" >&2 || exit 2
        ;;
esac
exit 0
