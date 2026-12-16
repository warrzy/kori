# Messagerie transactionnelle (LOT 01.6 / KOR-17)

## Principes

- Architecture SMTP configurable Super Admin (`/super-admin/emails`).
- Bac à sable hors production par défaut et **forcé** sauf `MAIL_ALLOW_REAL_SMTP=true` (R-MSG-03).
- Identifiants SMTP chiffrés en `platform_settings.secret` ; jamais renvoyés au frontend (R-MSG-04).
- Hôte SMTP autorisé via `config('kori.mail.allowed_hosts')`.
- File d’attente (`ShouldQueue`), **3 tentatives**, backoff 30 s / 120 s (R-MSG-01).
- Historique `mail_logs` (métadonnées seules) ; isolation entreprise via `/messagerie` (R-MSG-06).

## Où va le courrier selon l’environnement

| Environnement | Comportement | Ne pas confondre avec |
|---|---|---|
| **Tests CI / Pest** | mailer `array` — **aucun envoi réseau** | Mailpit |
| **Recette VPS (Docker `kori`)** | conteneur **`kori-mailpit`** (SMTP interne) ; **aucun port publié** (Postgres/Redis/Mailpit non exposés) | SMTP Hostinger / prod |
| **Production (LOT 13)** | mailer `smtp` réel après validation humaine + secrets hors Git | Sandbox |

Variables d’environnement (recette) : `MAIL_MAILER=mailpit`, `MAILPIT_HOST=kori-mailpit`, `MAIL_SANDBOX_MAILER=mailpit`, `MAIL_ALLOW_REAL_SMTP=false` (voir `.env.staging.example`). Secrets SMTP **hors Git**.

## UI

| Surface | Rôle |
|---|---|
| `/super-admin/emails` | Config SMTP, test connexion (`POST …/test-connexion`, throttle), test envoi (`POST …/test-envoi`), journal global |
| `/messagerie` | Historique de l’entreprise courante (`audit.view`) |
| `/profil` | Préférences notifications configurables (R-MSG-05) |

## Gabarits HTML

- Layout responsive FR : `resources/views/emails/layout.blade.php`
- Corps générique : `emails/notification` (+ variante texte)
- Contenu métier : classes `App\Modules\Messaging\Notifications\*` (et Marketing)
- Types **prévus** (`status=planned`) : place-holder `resources/views/emails/types/` + clés dans `config/kori.notifications`

Sous-ensemble critique livré : bienvenue, vérif e-mail, reset mdp, invitation, ouverture/clôture/écart caisse, démo/contact (leads), test SMTP.

## LOOP 07

```bash
make verify-mail
# ou : bash scripts/verify-mail.sh
```

Scénarios : `SC-MSG-01` … `SC-MSG-06` dans `contracts/scenarios.json`.

## Recette / agents

Tant que le deploy VPS depuis l’agent est bloqué (secrets `STAGING_*` / SSH), la validation runtime Mailpit sur préprod reste **en attente** — l’architecture et les routes sont déjà dans le code `lot-01.2`. Voir `docs/HANDOVER.md` et `docs/AUTONOMOUS-TASKS.json` (tâche `P1-SMTP-RECETTE`).

## Secrets

- Jamais committer `MAIL_PASSWORD` réel ni dump de `platform_settings.secret`.
- Hostinger SMTP réel uniquement si secret déjà présent en env / Super Admin ; sinon sandbox uniquement.