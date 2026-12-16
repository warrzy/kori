#!/usr/bin/env bash
# Activation UNIQUE du déploiement GitHub Actions → VPS (recette KORI).
# À lancer UNE FOIS en root sur le VPS. Idempotent et sûr : ne touche aucun
# autre projet Docker, ne modifie pas la base kori, n'installe pas de paquets.
#
# Usage :
#   sudo bash /var/www/kori/deploy/setup-github-deploy.sh
#   sudo KORI_DEPLOY_HOST=147.79.118.212 bash deploy/setup-github-deploy.sh
#
# Variables optionnelles :
#   KORI_DIR              (défaut /var/www/kori)
#   KORI_DEPLOY_USER      (défaut kori-deploy)
#   KORI_APP_USER         (défaut kori — utilisateur applicatif existant)
#   KORI_DEPLOY_HOST      (IP/FQDN pour STAGING_HOST + ssh-keyscan ; auto si omis)
#   KORI_PREPROD_URL      (défaut https://preprod.koricaisse.com)
#   KORI_ROTATE_DEPLOY_KEY=1  régénère la clé SSH même si elle existe déjà
#
# Sortie : instructions pour coller les secrets dans GitHub → Settings →
# Environments → « recette ». Aucun secret n'est écrit dans le dépôt.
#
# Modèle de confiance : la clé GitHub ≡ sudo -u kori pour deploy/verify uniquement.
# Pas d'élévation root. setup-preprod-https reste une action propriétaire (root SSH).
set -euo pipefail

DIR="${KORI_DIR:-/var/www/kori}"
DEPLOY_USER="${KORI_DEPLOY_USER:-kori-deploy}"
APP_USER="${KORI_APP_USER:-kori}"
PREPROD_URL="${KORI_PREPROD_URL:-https://preprod.koricaisse.com}"
HOME_DEPLOY="/home/${DEPLOY_USER}"
SSH_DIR="${HOME_DEPLOY}/.ssh"
KEY_PATH="${SSH_DIR}/id_ed25519_github"
KEY_COMMENT="github-actions@kori-recette"
SUDOERS_FILE="/etc/sudoers.d/kori-deploy"
WRAPPER_DIR="/usr/local/lib/kori"
BASIC_SECRET_FILE="/root/.kori-preprod-basic-auth"
BASH_BIN="$(command -v bash)"

log()  { printf '\033[36m[setup-github-deploy]\033[0m %s\n' "$*"; }
fail() { printf '\033[31m[setup-github-deploy] ERREUR : %s\033[0m\n' "$*" >&2; exit 1; }
have() { command -v "$1" >/dev/null 2>&1; }

[ "$(id -u)" -eq 0 ] || fail "à lancer en root (sudo bash deploy/setup-github-deploy.sh)"
[ -d "$DIR/.git" ] || fail "dépôt KORI introuvable dans $DIR — bootstrap d'abord"
id "$APP_USER" >/dev/null 2>&1 || fail "utilisateur applicatif « $APP_USER » absent — lancer deploy/bootstrap.sh"
have ssh-keygen || fail "ssh-keygen absent"
have ssh-keyscan || fail "ssh-keyscan absent"
have visudo || fail "visudo absent"
[ -n "$BASH_BIN" ] || fail "bash introuvable"

# ---------------------------------------------------------------------------
# 0. Hôte public (pour STAGING_HOST / known_hosts) — jamais hardcodé en secret
# ---------------------------------------------------------------------------
detect_host() {
  local h
  h="${KORI_DEPLOY_HOST:-}"
  if [ -z "$h" ]; then
    h="$(curl -4 -fsS --max-time 5 https://ifconfig.me 2>/dev/null || true)"
  fi
  if [ -z "$h" ]; then
    h="$(hostname -I 2>/dev/null | awk '{print $1}')"
  fi
  printf '%s' "$h"
}

HOST="$(detect_host)"
[ -n "$HOST" ] || fail "impossible de déterminer l'IP/hôte — définir KORI_DEPLOY_HOST"

log "Cible : user=$DEPLOY_USER → wrappers root → sudo -u $APP_USER (hôte $HOST)"
log "Isolation : docker compose -p kori uniquement ; aucun sudo root pour GHA"

# ---------------------------------------------------------------------------
# 1. Utilisateur système dédié (pas dans le groupe docker)
# ---------------------------------------------------------------------------
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
  log "Création de l'utilisateur système $DEPLOY_USER"
  useradd --system --create-home --home-dir "$HOME_DEPLOY" --shell /bin/bash "$DEPLOY_USER"
else
  log "Utilisateur $DEPLOY_USER déjà présent (idempotent)"
fi

if getent group "$APP_USER" >/dev/null 2>&1; then
  usermod -aG "$APP_USER" "$DEPLOY_USER" 2>/dev/null || true
fi
# Ne PAS ajouter kori-deploy au groupe docker.
chmod 755 "$DIR" 2>/dev/null || true

# ---------------------------------------------------------------------------
# 2. Clé SSH dédiée GitHub Actions (ed25519) + rotation avec révocation
# ---------------------------------------------------------------------------
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$SSH_DIR"
AUTH_KEYS="${SSH_DIR}/authorized_keys"
touch "$AUTH_KEYS"
chown "$DEPLOY_USER:$DEPLOY_USER" "$AUTH_KEYS"
chmod 600 "$AUTH_KEYS"

purge_pubkey_from_authorized() {
  local pub="$1" tmp
  [ -n "$pub" ] || return 0
  [ -f "$AUTH_KEYS" ] || return 0
  tmp="$(mktemp)"
  grep -vxF "$pub" "$AUTH_KEYS" > "$tmp" || true
  cat "$tmp" > "$AUTH_KEYS"
  rm -f "$tmp"
}

purge_gha_keys_from_authorized() {
  local tmp
  tmp="$(mktemp)"
  grep -vF "$KEY_COMMENT" "$AUTH_KEYS" > "$tmp" || true
  cat "$tmp" > "$AUTH_KEYS"
  rm -f "$tmp"
}

OLD_PUB=""
ROTATING=0
if [ -f "$KEY_PATH" ] && [ "${KORI_ROTATE_DEPLOY_KEY:-0}" != "1" ]; then
  log "Clé SSH existante conservée ($KEY_PATH) — KORI_ROTATE_DEPLOY_KEY=1 pour régénérer"
else
  ROTATING=1
  if [ -f "${KEY_PATH}.pub" ]; then
    OLD_PUB="$(cat "${KEY_PATH}.pub")"
  fi
  if [ -f "$KEY_PATH" ]; then
    log "Rotation de la clé SSH (sauvegarde .bak) + révocation authorized_keys"
    mv -f "$KEY_PATH" "${KEY_PATH}.bak.$(date +%Y%m%d%H%M%S)"
    mv -f "${KEY_PATH}.pub" "${KEY_PATH}.pub.bak.$(date +%Y%m%d%H%M%S)" 2>/dev/null || true
  fi
  purge_gha_keys_from_authorized
  [ -n "$OLD_PUB" ] && purge_pubkey_from_authorized "$OLD_PUB"
  log "Génération de la clé ed25519 (commentaire $KEY_COMMENT)"
  sudo -u "$DEPLOY_USER" ssh-keygen -t ed25519 -N "" -C "$KEY_COMMENT" -f "$KEY_PATH"
fi

PUB="$(cat "${KEY_PATH}.pub")"
if ! grep -qxF "$PUB" "$AUTH_KEYS" 2>/dev/null; then
  printf '%s\n' "$PUB" >> "$AUTH_KEYS"
  log "Clé publique ajoutée à $AUTH_KEYS"
else
  log "Clé publique déjà dans authorized_keys"
fi
chown "$DEPLOY_USER:$DEPLOY_USER" "$AUTH_KEYS"
chmod 600 "$AUTH_KEYS"
[ "$ROTATING" = "1" ] && log "Rotation : ancienne(s) clé(s) GHA retirée(s) de authorized_keys"

# ---------------------------------------------------------------------------
# 3. Wrappers root-owned + sudoers sans root / sans NOPASSWD:ALL / sans env_keep
# ---------------------------------------------------------------------------
# Wrappers root:root 0755 — kori ne peut pas les réécrire pour pivoter en root.
# Trust : clé GHA → deploy/verify projet kori uniquement (pas d'autres apps, pas root).
# setup-preprod-https : JAMAIS via GHA / kori-deploy — propriétaire en root SSH.
install -d -m 755 "$WRAPPER_DIR"

cat > "${WRAPPER_DIR}/gha-deploy.sh" <<EOF
#!/bin/bash
# Généré par setup-github-deploy.sh — ne pas éditer (écrasé à chaque run).
set -euo pipefail
cd "$DIR"
exec "$BASH_BIN" "$DIR/deploy/deploy.sh" "\$@"
EOF

cat > "${WRAPPER_DIR}/gha-verify.sh" <<EOF
#!/bin/bash
# Généré par setup-github-deploy.sh — ne pas éditer (écrasé à chaque run).
set -euo pipefail
cd "$DIR"
exec "$BASH_BIN" "$DIR/deploy/verify-server.sh" "\$@"
EOF

chmod 755 "${WRAPPER_DIR}/gha-deploy.sh" "${WRAPPER_DIR}/gha-verify.sh"
chown root:root "${WRAPPER_DIR}/gha-deploy.sh" "${WRAPPER_DIR}/gha-verify.sh"

TMP_SUDOERS="$(mktemp)"
cat > "$TMP_SUDOERS" <<EOF
# KORI — déploiement GitHub Actions (généré par deploy/setup-github-deploy.sh)
# Ne pas éditer à la main : relancer le script pour régénérer.
# Pas de sudo root. Pas de NOPASSWD:ALL. Pas d'env_keep.
Defaults:${DEPLOY_USER} !requiretty
${DEPLOY_USER} ALL=(${APP_USER}) NOPASSWD: ${WRAPPER_DIR}/gha-deploy.sh, ${WRAPPER_DIR}/gha-deploy.sh *, ${WRAPPER_DIR}/gha-verify.sh, ${WRAPPER_DIR}/gha-verify.sh *
EOF

if ! visudo -cf "$TMP_SUDOERS" >/dev/null; then
  rm -f "$TMP_SUDOERS"
  fail "sudoers invalide — rien n'a été installé"
fi
install -m 440 "$TMP_SUDOERS" "$SUDOERS_FILE"
rm -f "$TMP_SUDOERS"
log "sudoers installé : $SUDOERS_FILE (wrappers ${WRAPPER_DIR}/gha-*.sh uniquement, pas de root)"

# Vérification : sudoers liste les wrappers ; commande arbitraire refusée.
if ! sudo -u "$DEPLOY_USER" sudo -n -l -U "$DEPLOY_USER" 2>/dev/null | grep -q "${WRAPPER_DIR}/gha-deploy.sh"; then
  fail "sudoers : ${WRAPPER_DIR}/gha-deploy.sh non listé pour $DEPLOY_USER"
fi
if sudo -u "$DEPLOY_USER" sudo -n -u "$APP_USER" true 2>/dev/null; then
  fail "sécurité : sudo -u $APP_USER true ne doit PAS être autorisé (NOPASSWD trop large)"
fi

# ---------------------------------------------------------------------------
# 4. known_hosts via ssh-keyscan — échec = arrêt (pas de secret factice)
# ---------------------------------------------------------------------------
KNOWN_TMP="$(mktemp)"
if ! ssh-keyscan -t ed25519,rsa -T 5 "$HOST" > "$KNOWN_TMP" 2>/dev/null; then
  rm -f "$KNOWN_TMP"
  fail "ssh-keyscan a échoué pour $HOST — définir KORI_DEPLOY_HOST ou corriger le réseau, puis relancer"
fi
# Garder uniquement les lignes d'empreinte (pas les commentaires keyscan).
KNOWN_CONTENT="$(grep -vE '^[[:space:]]*(#|$)' "$KNOWN_TMP" || true)"
rm -f "$KNOWN_TMP"
if [ -z "$(printf '%s' "$KNOWN_CONTENT" | tr -d '[:space:]')" ]; then
  fail "ssh-keyscan n'a renvoyé aucune clé pour $HOST — STAGING_KNOWN_HOSTS ne sera pas exporté"
fi
log "ssh-keyscan OK pour $HOST ($(printf '%s\n' "$KNOWN_CONTENT" | wc -l) ligne(s))"

# ---------------------------------------------------------------------------
# 5. Basic Auth optionnel (si préprod HTTPS déjà basculée)
# ---------------------------------------------------------------------------
BASIC_USER=""
BASIC_PASS=""
if [ -f "$BASIC_SECRET_FILE" ]; then
  BASIC_USER="$(grep -E '^USER=' "$BASIC_SECRET_FILE" | head -1 | cut -d= -f2- || true)"
  BASIC_PASS="$(grep -E '^PASSWORD=' "$BASIC_SECRET_FILE" | head -1 | cut -d= -f2- || true)"
  [ -n "$BASIC_USER" ] || BASIC_USER="preprod"
fi

PRIV_KEY="$(cat "$KEY_PATH")"

# ---------------------------------------------------------------------------
# 6. Rapport propriétaire — coller dans GitHub Environment « recette »
# ---------------------------------------------------------------------------
echo
echo "═══════════════════════════════════════════════════════════════════"
echo "  Intervention propriétaire — secrets GitHub (environnement recette)"
echo "═══════════════════════════════════════════════════════════════════"
echo
echo "1. GitHub → Settings → Environments → créer « recette » si besoin"
echo "   (protection : reviewers optionnels ; PAS de secrets sur les PR forks)."
echo
echo "2. Ajouter les secrets suivants (valeurs générées sur ce VPS) :"
echo
echo "── STAGING_HOST ────────────────────────────────────────────────────"
printf '%s\n' "$HOST"
echo
echo "── STAGING_USER ────────────────────────────────────────────────────"
printf '%s\n' "$DEPLOY_USER"
echo
echo "── STAGING_SSH_KEY ─────────────────────────────────────────────────"
printf '%s\n' "$PRIV_KEY"
echo
echo "── STAGING_KNOWN_HOSTS ─────────────────────────────────────────────"
printf '%s\n' "$KNOWN_CONTENT"
echo
echo "── Optionnel (smoke HTTPS + landing) ───────────────────────────────"
echo "STAGING_PREPROD_URL="
printf '%s\n' "$PREPROD_URL"
if [ -n "$BASIC_PASS" ]; then
  echo "STAGING_BASIC_USER="
  printf '%s\n' "$BASIC_USER"
  echo "STAGING_BASIC_PASS="
  printf '%s\n' "$BASIC_PASS"
else
  echo "# Basic Auth introuvable ($BASIC_SECRET_FILE)."
  echo "# Après setup-preprod-https.sh :"
  echo "#   sudo grep -E '^(USER|PASSWORD)=' $BASIC_SECRET_FILE"
  echo "STAGING_BASIC_USER=preprod"
  echo "STAGING_BASIC_PASS=<mot de passe Basic Auth préprod>"
fi
echo
echo "3. Vérifier le workflow :"
echo "   gh workflow run deploy-staging.yml -f ref=lot-01.2 -f verify=true"
echo "   # ou push sur lot-* avec CI verte → déclenchement auto (workflow_run)."
echo
echo "4. HTTPS préprod (hors GHA) — une fois, en root SSH :"
echo "   sudo bash $DIR/deploy/setup-preprod-https.sh"
echo
echo "5. Sécurité rappelée :"
echo "   - Ne jamais committer ces valeurs ni les coller dans une issue/PR."
echo "   - $DEPLOY_USER : PAS docker, PAS sudo root."
echo "   - sudoers : uniquement ${WRAPPER_DIR}/gha-deploy.sh et gha-verify.sh en tant que $APP_USER."
echo "   - Trust : clé GHA ≡ déploiement/verify projet kori (pas d'autres apps, pas root)."
echo "   - Rotation : KORI_ROTATE_DEPLOY_KEY=1 révoque l'ancienne clé dans authorized_keys."
echo "   - ssh-keyscan en échec → script stoppé (pas de STAGING_KNOWN_HOSTS factice)."
echo "   - Concurrency GitHub « deploy-staging » + verrou flock côté serveur."
echo "═══════════════════════════════════════════════════════════════════"
echo
log "Terminé. Clé privée affichée ci-dessus — la copier puis effacer l'historique terminal si besoin."
log "Fichiers locaux (hors git) : $KEY_PATH , $SUDOERS_FILE , $AUTH_KEYS , $WRAPPER_DIR/gha-*.sh"
exit 0
