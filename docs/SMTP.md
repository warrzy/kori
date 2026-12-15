# Messagerie transactionnelle (LOT 01.2)

## Architecture

- Module `Messaging` : file d’attente (3 tentatives), historique `mail_logs` sans contenu ni secrets (R-MSG-01).
- Dédoublonnage par clé (R-MSG-02).
- Bac à sable hors production par défaut (R-MSG-03) : Mailpit / mailer `log`.
- Identifiants SMTP chiffrés en `platform_settings.secret` ; jamais renvoyés au frontend (R-MSG-04).
- E-mails de sécurité non désactivables ; notifications caisse configurables (R-MSG-05).
- Marketing MailerLite séparé + consentement (R-MSG-07).

## Configuration

Super Admin → `/super-admin/emails` : hôte autorisé (`config('kori.mail.allowed_hosts')`), test connexion / test envoi (sandbox).

Variables d’environnement : secrets SMTP **hors Git** (`.env`). Tests : mailer `array` / `log`, aucun envoi réel.

## Types

Voir `config('kori.notifications')` : `implemented` vs `planned` (reçus PDF, rapports, etc. = lots futurs).
