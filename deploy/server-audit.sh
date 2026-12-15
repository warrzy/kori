#!/usr/bin/env bash
# Audit du serveur AVANT toute installation KORI.
# STRICTEMENT EN LECTURE SEULE : aucune installation, aucun redémarrage, aucune modification.
# Usage : ssh root@VPS 'bash -s' < deploy/server-audit.sh   (ou .\scripts\kori.ps1 server-audit)
set -u
section() { printf '\n===== %s =====\n' "$1"; }
have() { command -v "$1" >/dev/null 2>&1; }

section "Système"
cat /etc/os-release 2>/dev/null | grep -E '^(PRETTY_NAME|VERSION_ID)='
uname -r; uptime
section "Processeur"
lscpu 2>/dev/null | grep -E '^(Model name|CPU\(s\)|Architecture)' || nproc
section "Mémoire"
free -h
section "Disque"
df -hT -x tmpfs -x devtmpfs -x overlay 2>/dev/null
section "Docker"
if have docker; then docker --version; docker compose version 2>/dev/null || echo "docker compose (plugin) absent"
    echo "--- conteneurs"; docker ps -a --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}'
    echo "--- réseaux"; docker network ls --format '{{.Name}}\t{{.Driver}}'
    echo "--- volumes"; docker volume ls --format '{{.Name}}'
    echo "--- espace Docker"; docker system df 2>/dev/null
else echo "Docker absent"; fi
section "PHP / Composer / Node"
have php && { php -v | head -1; php -m | tr '\n' ' '; echo; } || echo "PHP absent (hôte)"
have composer && composer --version 2>/dev/null | head -1 || echo "Composer absent (hôte)"
have node && echo "Node $(node -v) / npm $(npm -v 2>/dev/null)" || echo "Node absent (hôte)"
section "Bases et cache (hôte)"
have psql && psql --version || echo "psql absent"
systemctl is-active postgresql 2>/dev/null | sed 's/^/postgresql: /'
have redis-server && redis-server --version || echo "redis-server absent"
systemctl is-active redis-server 2>/dev/null | sed 's/^/redis: /'
section "Serveurs web"
for s in nginx apache2 httpd caddy traefik; do systemctl is-active "$s" >/dev/null 2>&1 && echo "$s : actif"; done
have nginx && { nginx -v 2>&1; ls /etc/nginx/sites-enabled 2>/dev/null; }
section "Ports en écoute"
ss -tlnp 2>/dev/null | awk 'NR==1 || /LISTEN/'
section "Applications hébergées"
ls -la /var/www 2>/dev/null; ls /opt 2>/dev/null; ls /home 2>/dev/null
section "Pare-feu"
have ufw && ufw status 2>/dev/null | head -20
section "Accès réseau"
for url in https://repo.packagist.org/packages.json https://github.com https://registry.npmjs.org https://hub.docker.com; do
    code=$(curl -sS -o /dev/null -w '%{http_code}' --max-time 10 "$url" 2>/dev/null || echo "échec")
    echo "$url -> $code"
done
section "Ports candidats pour KORI (libres ?)"
for p in 8080 8081 8090 8180 18080; do ss -tln | grep -q ":$p " && echo "$p : occupé" || echo "$p : libre"; done
echo; echo "Audit terminé (aucune modification effectuée)."
