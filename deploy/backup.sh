#!/usr/bin/env bash
# Sauvegarde de la base de recette « kori » (jamais d'écriture sur les autres bases).
# Usage : deploy/backup.sh [libellé]
source "$(dirname "$0")/lib.sh"
label="${1:-manuel}"
mkdir -p "$BACKUP_DIR"; chmod 700 "$BACKUP_DIR"
file="$BACKUP_DIR/kori-$(date +%Y%m%d-%H%M%S)-$(current_release | cut -c1-8)-${label}.sql.gz"
log "Sauvegarde → $file"
kc exec -T kori-postgres pg_dump -U kori -d kori --no-owner --clean --if-exists | gzip -9 > "$file"
[ -s "$file" ] || fail "sauvegarde vide"
chmod 600 "$file"
# Conservation : 20 dernières sauvegardes.
ls -1t "$BACKUP_DIR"/kori-*.sql.gz 2>/dev/null | tail -n +21 | xargs -r rm -f
log "Sauvegarde terminée ($(du -h "$file" | cut -f1))."
