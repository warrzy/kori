#!/usr/bin/env bash
# État de la recette KORI.
source "$(dirname "$0")/lib.sh"
echo "Release déployée : $(current_release)"
echo "Branche/commit du dépôt : $(git rev-parse HEAD)"
kc ps --format 'table {{.Name}}\t{{.Status}}\t{{.Ports}}'
if wait_healthy; then echo "Santé /up : OK (127.0.0.1:$(http_port))"; else echo "Santé /up : ÉCHEC"; fi
echo; docker stats --no-stream --format 'table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}' $(kc ps -q) 2>/dev/null
echo; df -h "$KORI_DIR" | tail -1
echo "Sauvegardes : $(ls -1 "$BACKUP_DIR"/*.sql.gz 2>/dev/null | wc -l) (dernière : $(ls -1t "$BACKUP_DIR"/*.sql.gz 2>/dev/null | head -1 | xargs -r basename))"
