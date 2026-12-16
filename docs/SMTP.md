# Messagerie transactionnelle (LOT 01.6 / KOR-17)

Documentation d’exploitation et de développement — **aucun identifiant SMTP réel** dans ce dépôt.

## Principes

| Règle | Résumé |
|---|---|
| **R-MSG-01** | File d’attente, 3 tentatives max, historique `mail_logs` (métadonnées uniquement) |
| **R-MSG-02** | Dédoublonnage par clé fonctionnelle (`dedup_key`) |
| **R-MSG-03** | Bac à sable par défaut hors production — forcé sauf `MAIL_ALLOW_REAL_SMTP=true` |
| **R-MSG-04** | Mot de passe SMTP chiffré (`platform_settings.secret`), jamais renvoyé au frontend |
| **R-MSG-05** | E-mails de sécurité toujours envoyés (non désactivables) ; préférences sur `/profil` |
| **R-MSG-06** | Historique entreprise isolé (`/messagerie`) ; Super Admin voit l’historique global |
| **R-MSG-07** | MailerLite (campagnes) ≠ messagerie transactionnelle |

Hôte SMTP autorisé : `config('kori.mail.allowed_hosts')`.

## Architecture

```mermaid
flowchart LR
    subgraph app [Application KORI]
        EV[Événements métier]
        L[Listeners Messaging]
        N[KoriNotification ShouldQueue]
        MC[MailConfigurator]
        ML[(mail_logs)]
    end
    subgraph mailers [Mailers Laravel]
        ARRAY[array / log — tests]
        MP[mailpit — recette Docker]
        SMTP[smtp — production LOT 13]
    end
    EV --> L --> N
    N --> MC
    N --> ML
    MC --> ARRAY
    MC --> MP
    MC --> SMTP
```

- **Module** : `app/Modules/Messaging/` (notifications, `MailSettings`, `MailConfigurator`, listeners).
- **Administration** : `EmailController` → Inertia `Platform/Emails` **et** CLI :
  - `php artisan kori:mail:configure` — SMTP interactif (mdp via invite secrète ou `MAIL_PASSWORD`, **jamais** en argv)
  - `php artisan kori:mail:test` — connexion et/ou envoi de preuve (`--send --to=…`)
  - `php artisan kori:mail:diagnose` — config, sandbox, `leads_notify_email`, journal 24 h
- **Gabarits** : `resources/views/emails/layout.blade.php` + `emails/notification` — responsive, `lang="fr"`.
- Types **prévus** : `resources/views/emails/types/` + clés `status=planned` dans `config/kori.notifications`.
- **Alertes admin (R-MSG-08)** : `leads_notify_email` reçoit contact, démo, devis, partenariat, souscription **et** nouvelles inscriptions (`platform.company_registered`).

## Types d’e-mails implémentés

| Clé | Usage |
|---|---|
| `account.welcome` | Inscription / création d’entreprise |
| `account.verify_email` | Vérification d’adresse |
| `account.password_reset` | Lien de réinitialisation (jeton **uniquement** dans le lien) |
| `account.password_changed` | Après changement de mot de passe |
| `member.invitation` | Invitation collaborateur |
| `member.invitation_accepted` | Invitation acceptée (configurable) |
| `member.added` | Ajout direct à une entreprise |
| `cash.session_*` | Ouverture, clôture, écart, validation |
| `marketing.lead_received` | Contact / **démo** / devis / partenariat |
| `marketing.subscription_intent` | Souscription 9 étapes |
| `billing.subscription_suspended` | Suspension abonnement |
| `platform.smtp_test` | Test d’envoi Super Admin |
| `platform.company_registered` | Alerte admin — nouvelle inscription |

## Où va le courrier selon l’environnement

| Environnement | Comportement | Ne pas confondre avec |
|---|---|---|
| **Tests CI / Pest** | `MAIL_MAILER=array` (phpunit.xml) — **aucun envoi réseau** | Mailpit |
| **Recette VPS (Docker `kori`)** | Conteneur **`kori-mailpit`** (SMTP interne) ; **aucun port publié** | SMTP Hostinger / prod |
| **Production (LOT 13)** | Mailer `smtp` réel après validation humaine | Sandbox |

Variables recette (`.env.staging.example`) : `MAIL_MAILER=mailpit`, `MAILPIT_HOST=kori-mailpit`, `MAIL_SANDBOX_MAILER=mailpit`, `MAIL_ALLOW_REAL_SMTP=false`. Secrets SMTP **hors Git**.

### Mailpit en recette

- Service : `docker-compose.staging.yml` → `kori-mailpit` (`axllent/mailpit`).
- Accès UI/API : réseau Docker uniquement. Inspection : logs du conteneur ou exec dans le stack `kori`.
- `MailConfigurator` bascule sur `mailpit` en bac à sable ; sinon `log` pour éviter tout SMTP réel (R-MSG-03).

## UI

| Surface | Rôle |
|---|---|
| `/super-admin/emails` | Config SMTP, test connexion / envoi (throttle), journal global, catalogue des types |
| `/messagerie` | Historique entreprise (`audit.view`) |
| `/profil` | Préférences notifications (R-MSG-05) |

Super Admin : auth plateforme + 2FA. Le client ne reçoit que `password_set`, jamais le mot de passe.

## File d’attente et historique

- `KoriNotification` : `ShouldQueue`, `$tries = 3`, backoff 30 s / 120 s.
- Tests : `QUEUE_CONNECTION=sync`.
- Table `mail_logs` : métadonnées seules — **jamais** de corps, jeton ni mot de passe.

## LOOP 07 — tests

| Fichier | Rôle |
|---|---|
| `TransactionalMailTest.php` | Envoi via mailer `array`, parcours inscription / sécurité / caisse / leads |
| `MailSettingsTest.php` | Super Admin SMTP, hôte autorisé, accès (SC-MSG-01) |
| `SandboxAndDeliveryTest.php` | Bac à sable forcé, historique, dédoublonnage (SC-MSG-02/03) |
| `MailLogIsolationTest.php` | Isolation entreprise / vue globale (SC-MSG-04) |
| `HtmlTemplatesTest.php` | Gabarits HTML FR, tokens hors logs (SC-MSG-05) |
| `QueueRetriesTest.php` | Tentatives et backoff (SC-MSG-06) |
| `MailCommandsTest.php` | CLI configure/test/diagnose + alerte inscription (SC-MSG-07/08) |

```bash
make verify-mail
# ou : bash scripts/verify-mail.sh
./vendor/bin/pest tests/Feature/Messaging
# Preuve Mailpit dans le stack Docker kori (préprod / local staging) :
bash deploy/verify-mail-docker.sh
```

Scénarios : `SC-MSG-01` … `SC-MSG-08` dans `contracts/scenarios.json`.

## Recette / agents

Deploy VPS depuis l’agent bloqué (secrets `STAGING_*` / SSH) : validation runtime Mailpit sur préprod **en attente**. Voir `docs/HANDOVER.md` et `docs/AUTONOMOUS-TASKS.json` (`P1-SMTP-RECETTE`).

## Déploiement / MX / SPF / DKIM

- **Ne pas** modifier DNS depuis ce dépôt.
- SMTP réel : validation produit + LOT 13 ; config Super Admin + variables serveur hors Git.

## Dette connue

- Aperçu HTML des gabarits dans l’admin : non implémenté.
- Types `planned` : déclenchés avec les lots ventes / rapports / trésorerie.
- MailerLite : flux séparé des notifications Laravel.