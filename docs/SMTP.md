# Messagerie transactionnelle (LOT 01.2)

## Principes

- Architecture SMTP configurable Super Admin (`/super-admin/emails`).
- Bac à sable hors production par défaut (R-MSG-03).
- Identifiants SMTP chiffrés en `platform_settings.secret` ; jamais renvoyés au frontend (R-MSG-04).

## Où va le courrier selon l’environnement

| Environnement | Comportement | Ne pas confondre avec |
|---|---|---|
| **Tests CI / Pest** | mailer `array` ou `log` — **aucun envoi réseau** | Mailpit |
| **Recette VPS (Docker `kori`)** | conteneur **`kori-mailpit`** (SMTP interne) ; **aucun port publié** (Postgres/Redis/Mailpit non exposés) | SMTP Hostinger / prod |
| **Production (LOT 13)** | mailer `smtp` réel après validation humaine | Sandbox |

Variables d’environnement (recette) : `MAIL_MAILER=mailpit`, `MAILPIT_HOST=kori-mailpit`, `MAIL_SANDBOX_MAILER=mailpit` (voir `.env.staging.example`). Secrets SMTP **hors Git**.

## UI Super Admin

Super Admin → `/super-admin/emails` : hôte autorisé (`config('kori.mail.allowed_hosts')`), test connexion / test envoi (sandbox : visible dans Mailpit ou le journal).
