# Messagerie transactionnelle (LOT 01.2)

Documentation d’exploitation et de développement — **aucun identifiant SMTP réel** dans ce dépôt.

## Principes

| Règle | Résumé |
|---|---|
| **R-MSG-01** | File d’attente, 3 tentatives max, historique `mail_logs` (métadonnées uniquement) |
| **R-MSG-02** | Dédoublonnage par clé fonctionnelle (`dedup_key`) |
| **R-MSG-03** | Bac à sable par défaut hors production — aucun envoi externe sans désactivation explicite |
| **R-MSG-04** | Mot de passe SMTP chiffré (`platform_settings.secret`), jamais renvoyé au frontend |
| **R-MSG-05** | E-mails de sécurité toujours envoyés (non désactivables) |
| **R-MSG-06** | Historique entreprise isolé ; Super Admin voit l’historique global |
| **R-MSG-07** | MailerLite (campagnes) ≠ messagerie transactionnelle |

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
- **Administration** : `app/Modules/Platform/Http/Controllers/EmailController.php` → Inertia `Platform/Emails`.
- **Gabarit HTML** : `resources/views/emails/notification.blade.php` (+ variante texte) — responsive, `lang="fr"`, tons `default` / `info` / `warning` / `success` / `danger`.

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

Types `status: planned` dans `config/kori.php` : architecture prête, événement métier à venir (ventes PDF, rapports, trésorerie…).

## Où va le courrier selon l’environnement

| Environnement | Comportement | Ne pas confondre avec |
|---|---|---|
| **Tests CI / Pest** | `MAIL_MAILER=array` (phpunit.xml) — **aucun envoi réseau** | Mailpit |
| **Recette VPS (Docker `kori`)** | Conteneur **`kori-mailpit`** (SMTP interne) ; **aucun port publié** sur l’hôte | SMTP Hostinger / prod |
| **Production (LOT 13)** | Mailer `smtp` réel après validation humaine | Sandbox |

Variables d’environnement recette (voir `.env.staging.example`) :

- `MAIL_MAILER=mailpit`
- `MAILPIT_HOST=kori-mailpit`
- `MAIL_SANDBOX_MAILER=mailpit`
- `MAIL_SANDBOX=true` (défaut hors `production` via `config/kori.php`)

Secrets SMTP : variables d’environnement ou saisie Super Admin — **jamais dans Git**.

### Mailpit en recette

- Service : `docker-compose.staging.yml` → `kori-mailpit` (image `axllent/mailpit`).
- Accès UI/API : **réseau Docker uniquement** (pas d’exposition Internet). Pour inspecter les messages : `docker compose -p kori -f docker-compose.staging.yml logs kori-mailpit` ou exec depuis un conteneur du stack.
- `MailConfigurator` bascule sur le mailer `mailpit` quand le bac à sable est actif et `MAIL_SANDBOX_MAILER=mailpit`. Sans mailer sandbox valide, le mailer `log` est utilisé pour éviter tout SMTP réel (R-MSG-03).

## UI Super Admin — `/super-admin/emails`

Accessible après authentification plateforme + 2FA (`platform.admin`, `platform.2fa`).

Fonctions :

1. Activer / désactiver la messagerie.
2. Mode **bac à sable** vs production (production = LOT 13).
3. Fournisseur SMTP (préréglages Hostinger, Brevo, MailerSend, SES, Mailpit).
4. Hôte limité à `config('kori.mail.allowed_hosts')`.
5. **Test connexion** (TCP AUTH, sans envoi) et **test d’envoi** (`SmtpTestNotification`).
6. Historique paginé (`mail_logs`) + filtres par statut (`queued`, `sent`, `failed`, `skipped`).
7. Catalogue des types (`config/kori.notifications`) avec statut `implemented` / `planned`.

Le mot de passe n’apparaît jamais côté client : seul `password_set` est renvoyé.

## File d’attente

- Toutes les `KoriNotification` implémentent `ShouldQueue` (`$tries = 3`, backoff 30 s / 120 s).
- Workers : redémarrage recommandé après modification SMTP (`queue:restart`, déjà appelé depuis l’admin).
- En tests : `QUEUE_CONNECTION=sync` (envoi immédiat, historique mis à jour).

## Historique `mail_logs`

Table créée par `database/migrations/2026_12_15_000300_create_messaging_tables.php`.

Colonnes utiles : `type`, `recipient`, `subject`, `status`, `sandbox`, `mailer`, `dedup_key`, `error` (sanitisé), horodatages.

**Jamais** de corps de message, jeton de réinitialisation ni mot de passe.

## Tests

| Fichier | Rôle |
|---|---|
| `tests/Feature/Messaging/TransactionalMailTest.php` | Envoi réel via mailer `array`, sujets / destinataires, HTML, dédoublonnage |
| `tests/Feature/Messaging/PlatformMailAdminTest.php` | Super Admin, validation hôte, non-fuite du secret |
| `tests/Feature/Messaging/MailConfiguratorTest.php` | Bascule sandbox → `log` / `mailpit` |
| `tests/Feature/Auth/PasswordResetTest.php` | Parcours reset (notification mockée pour le jeton) |

Commandes :

```bash
make verify-fast          # après modifications localisées
./vendor/bin/pest tests/Feature/Messaging
```

## Déploiement / MX / SPF / DKIM

- **Ne pas** modifier DNS (MX, SPF, DKIM) depuis ce dépôt.
- Passage en SMTP réel : validation produit + LOT 13 ; configuration Super Admin + variables serveur hors Git.

## Dette connue

- Aperçu HTML des gabarits dans l’admin : non implémenté (liste des types seulement).
- Types `planned` : déclenchés quand les lots ventes / rapports / trésorerie seront livrés.
- MailerLite : clés optionnelles dans `config/kori.php`, flux séparé des notifications Laravel.