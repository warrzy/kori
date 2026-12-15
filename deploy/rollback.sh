#!/usr/bin/env bash
# Retour à la release précédente (images conservées localement).
# Usage : deploy/rollback.sh [--to <SHA>] [--with-db]
#   --with-db : restaure aussi la dernière sauvegarde prise avant le déploiement annulé.
source "$(dirname "$0")/lib.sh"
target=""; with_db=0
while [ $# -gt 0 ]; do case "$1" in
    --to) target="$2"; shift 2 ;;
    --with-db) with_db=1; shift ;;
    *) fail "option inconnue : $1" ;;
esac; done

current="$(current_release)"
if [ -z "$target" ]; then
    target="$(awk '{print $2}' "$RELEASES_LOG" 2>/dev/null | grep -vx "$current" | tail -1)"
fi
[ -n "$target" ] || fail "aucune release précédente connue"
docker image inspect "kori-app:$target" >/dev/null 2>&1 || fail "image kori-app:$target absente : redéployer avec deploy.sh $target"

log "Retour arrière : $current → $target"
if [ "$with_db" -eq 1 ]; then
    backup="$(ls -1t "$BACKUP_DIR"/kori-*-avant-$(echo "$current" | cut -c1-8).sql.gz 2>/dev/null | head -1)"
    [ -n "$backup" ] || fail "aucune sauvegarde « avant-$(echo "$current" | cut -c1-8) » trouvée"
    "$KORI_DIR/deploy/backup.sh" "avant-rollback"
    log "Restauration de $backup"
    gunzip -c "$backup" | kc exec -T kori-postgres psql -q -U kori -d kori -v ON_ERROR_STOP=1 >/dev/null
fi

git checkout --quiet --detach "$target"
export KORI_RELEASE="$target"
kc up -d --remove-orphans kori-app kori-worker kori-scheduler kori-nginx
kc exec -T kori-app php artisan optimize >/dev/null
wait_healthy || fail "la release $target ne répond pas"
echo "$target" > "$RELEASE_FILE"
echo "$(date -Iseconds) $target rollback" >> "$RELEASES_LOG"
log "Retour arrière terminé : $target"
