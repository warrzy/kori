#!/usr/bin/env bash
# Déploiement d'une révision en recette, avec sauvegarde préalable et retour arrière automatique.
# Usage : deploy/deploy.sh <branche|SHA>   (par défaut : origin/lot-courant suivi)
source "$(dirname "$0")/lib.sh"
exec 9>"$KORI_DIR/.deploy.lock"; flock -n 9 || fail "un déploiement est déjà en cours"

ref="${1:-${KORI_BRANCH:-lot-01}}"
[ -f .env ] || fail ".env absent : lancer d'abord deploy/bootstrap.sh"
[ -z "$(git status --porcelain --untracked-files=no)" ] || fail "fichiers suivis modifiés sur le serveur : déploiement refusé"

previous="$(current_release)"
git fetch --quiet origin
# Un SHA est utilisé tel quel ; un nom de branche est toujours lu sur origin (jamais une branche locale périmée).
[[ "$ref" =~ ^[0-9a-f]{7,40}$ ]] || ref="origin/$ref"
sha="$(git rev-parse "$ref^{commit}")" || fail "révision introuvable : $ref"
log "Déploiement de $sha (précédent : $previous)"

# 1. Sauvegarde avant migration (si la base existe déjà).
if kc ps --status running --services 2>/dev/null | grep -qx kori-postgres; then
    "$KORI_DIR/deploy/backup.sh" "avant-$(echo "$sha" | cut -c1-8)"
fi

# 2. Code et images de la release.
git checkout --quiet --detach "$sha"
export KORI_RELEASE="$sha"
log "Construction des images kori-app:$sha et kori-web:$sha"
kc build --pull kori-app kori-nginx

# 3. Services de données, migrations, puis application.
# Retries : pull concurrent push+PR en CI peut saturer ECR public / Docker Hub (toomanyrequests).
kc_retry 5 15 -- pull kori-postgres kori-redis
kc_retry 5 15 -- up -d --wait kori-postgres kori-redis
kc run --rm --no-deps kori-app php artisan migrate --force
# Offres provisoires (idempotent : une offre modifiée depuis le Super Admin n'est jamais écrasée).
kc run --rm --no-deps kori-app php artisan kori:plans:install
# mailpit (axllent) reste sur Docker Hub : pull séparé avec retries avant le up applicatif.
kc_retry 5 15 -- pull kori-mailpit
kc_retry 5 15 -- up -d --remove-orphans kori-app kori-worker kori-scheduler kori-nginx
kc exec -T kori-app php artisan optimize >/dev/null
kc exec -T kori-app php artisan view:clear >/dev/null || true
kc exec -T kori-app php artisan queue:restart >/dev/null || true

# 4. Contrôle après déploiement ; retour arrière automatique en cas d'échec.
if wait_healthy; then
    echo "$sha" > "$RELEASE_FILE"
    echo "$(date -Iseconds) $sha" >> "$RELEASES_LOG"
    log "Recette opérationnelle : $sha (http://127.0.0.1:$(http_port))"
else
    log "Contrôle /up en échec : retour à $previous"
    [ "$previous" != "latest" ] && KORI_RELEASE="$previous" "$KORI_DIR/deploy/rollback.sh" --to "$previous"
    fail "déploiement de $sha annulé"
fi
