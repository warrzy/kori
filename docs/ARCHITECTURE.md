# Architecture KORI

## Vue d'ensemble

```
Navigateur (Vue 3 + TS)  ──Inertia──►  Laravel 13 (monolithe modulaire)  ──►  PostgreSQL 16
        │                                     │
   Pages/<Module>                     app/Modules/<Module>
   Components/ui                      Actions · Models · Policies · Events
   Composables                        Http (Controllers, Requests) · routes.php
```

Monolithe modulaire : un seul déploiement, des frontières de modules nettes qui
permettront d'extraire un module si nécessaire.

## Modules

| Module | Responsabilité | Lot |
|---|---|---|
| `Core` | Noyau partagé : `Money`, `Currency`, `OhadaCountry`, tenancy (`BelongsToCompany`, `CurrentCompany`), rôles/permissions, audit, contrats | 01 |
| `Tenancy` | Entreprises, membres, sélection de l'entreprise active, paramètres | 01 |
| `Identity` | Authentification, inscription, mot de passe, profil | 01 |
| `Cash` | Caisses, affectations, sessions, billetage, clôtures X/Z | 01 / 03 |
| `Dashboard` | Tableau de bord | 01 |
| `Audit` | Consultation du journal d'audit | 01 |
| `Billing` | Offres, abonnements, limites | 01.2 |
| `Platform` | Super Admin `/super-admin` | 01.2 |
| `Messaging` | E-mails transactionnels, SMTP | 01.2 |
| `Hardware` | Fondations POS et simulateurs | 01.2 |
| `Integrations` | Webhooks signés | 01.2 |
| `Marketing` | Site commercial public, CMS Super Admin, leads, souscription, consentement MailerLite | 01.4 |
| `CashMovements` | Encaissements / décaissements, journal, catégories, tiers, bons PDF | 02 |
| `Expenses` | Demandes de dépenses, workflow de validation, GED justificatifs | 04 |
| `Sales` | Ventes / tickets, numérotation, encaissement | 04 |
| `Purchases` | Achats fournisseurs | 05 |
| `Inventory` | Stocks | 06 |
| `MobileMoney` | Opérateurs Mobile Money | 07 |
| `Banking` | Banque, virements de fonds | 08 |
| `Accounting` | Comptabilité SYSCOHADA | 09–10 |
| `Sync` | Hors connexion | 11 |

Structure d'un module :

```
app/Modules/Cash/
  Actions/            cas d'usage (une classe = une action métier, transaction DB)
  Enums/              états, coupures…
  Events/             événements de domaine (CashSessionClosed…)
  Exceptions/         erreurs métier (messages en français)
  Http/Controllers/
  Http/Requests/      validation + messages
  Models/
  Policies/
  Providers/CashServiceProvider.php
  routes.php
```

Les modules sont déclarés dans `config/kori.php` (`modules`). Le
`ModuleServiceProvider` enregistre chaque provider de module actif et charge
ses routes dans le groupe `web` + `auth` + `company`. Au LOT 12 l'activation
sera pilotée par l'abonnement de l'entreprise.

## Multi-entreprises (tenancy)

- Base unique, colonne `company_id` sur chaque table métier.
- `App\Modules\Core\Tenancy\CurrentCompany` (singleton de requête) contient l'entreprise active.
- Le middleware `company` (`EnsureCurrentCompany`) résout l'entreprise active depuis
  `users.current_company_id`, vérifie l'adhésion active (R-ENT-06), sinon bascule
  sur une autre adhésion ou déconnecte.
- Le trait `BelongsToCompany` ajoute un *global scope* filtrant sur l'entreprise
  active et renseigne `company_id` à la création. Si aucune entreprise n'est active,
  le scope ne renvoie **aucune** ligne (échec fermé).
- Exceptions (pas de `BelongsToCompany`) : `Company`, `Membership` ; `MailLog` /
  `NotificationPreference` (`company_id` facultatif, filtrage explicite) ;
  `SubscriptionIntent` (lead CRM plateforme, `company_id` seulement après activation).
- Liaison de route par `uuid` : une ressource d'une autre entreprise donne 404 (R-ENT-02).
- `tests/Feature/Isolation` vérifie chaque route métier avec deux entreprises.

## Rôles et permissions

`Role` (enum) × `Permission` (enum) dans `Core/Authorization`. La matrice est
définie dans `Role::permissions()` et documentée dans `REGLES.md` (R-ROL-02).
Le rôle est porté par l'adhésion (`company_user.role`) : un utilisateur peut être
propriétaire d'une entreprise et caissier dans une autre. Les Policies combinent
permission + règles d'affectation (caissier ↔ caisse). Les permissions effectives
sont partagées au frontend (`auth.permissions`) pour masquer les actions ;
le backend reste l'unique garant.

## Argent

- `Money` : valeur immuable (montant entier en unités mineures + `Currency`),
  opérations `plus`, `minus`, `isZero`, `format()` (`37 000 FCFA`).
- `Currency` : XOF, XAF, GNF, KMF, CDF — décimales, symbole, coupures (billetage).
- Colonnes `bigint` ; jamais de `float`.

## Sessions de caisse

```
          open()                close()               validate()
 (aucune) ───────► OUVERTE ───────────► CLÔTURÉE ─────────────► VALIDÉE (immuable)
```

- `OpenCashSession`, `CloseCashSession`, `ValidateCashSession` : actions
  transactionnelles avec verrou `SELECT … FOR UPDATE` sur la caisse.
- Index unique partiel PostgreSQL `cash_sessions(cash_register_id) WHERE status = 'open'` (R-SES-01).
- Solde théorique : `CashBalanceCalculator` additionne les contributions des
  services taggés `kori.cash_balance_providers` (interface `CashBalanceProvider`).
  Le LOT 02 enregistre `MovementsCashBalanceProvider` (espèces uniquement ;
  Mobile Money / banque exclus du solde de session).
- LOT 03 clôtures : `DetailedCashFlowProvider` (entrées/sorties),
  `PaymentReconciliationProvider` (rapprochement par moyen), `ClosureSummary`,
  exports PDF/Excel des rapports X/Z (`SessionReportPdf`, `SessionReportExcel`).
- Événements `CashSessionOpened|Closed|Validated` : la comptabilité (LOT 09)
  s'y abonnera pour générer les écritures (compte 57x de la caisse).

## Préparation hors connexion (LOT 11)

- `uuid` sur toutes les entités métier (identifiant public et de synchronisation).
- `client_reference` (UUID généré par le client) pour l'idempotence des créations.
- Horodatages serveur ; les actions métier sont déjà isolées (rejouables par la file de synchronisation).

## Audit

Table `audit_logs` en ajout seul. `AuditLogger::log(action, subject, changes)`
renseigne entreprise, utilisateur, IP, agent. Libellés d'action traduits côté frontend.

## Frontend

- `resources/js/app.ts` : Inertia + Ziggy (`route()` typé).
- `Layouts/AppLayout.vue` : barre latérale (desktop) / tiroir (mobile), sélecteur
  d'entreprise, messages flash.
- `Components/ui/*` : boutons, champs, sélecteurs, cartes, badges, tableau, modale.
- `Composables/useMoney.ts` (formatage `Intl.NumberFormat('fr-FR')`), `usePermissions.ts`.
- `types/` : types partagés (miroir des ressources renvoyées par Laravel).

## Environnements

| Environnement | Lancement | Base | Rôle |
|---|---|---|---|
| Local | `make dev` | `kori` | Développement |
| Tests | Pest / Playwright | `kori_test` / `kori_e2e` | Réinitialisées automatiquement |
| CI | GitHub Actions | services PostgreSQL éphémères | Preuve d'exécution à chaque push |
| Recette | VPS, `docker-compose.staging.yml` (projet `kori`) | `kori` (sauvegardée) | Validation technique et métier |

Recette : `kori-nginx` (127.0.0.1 uniquement) → `kori-app` (PHP-FPM) ; `kori-worker`
(files Redis), `kori-scheduler`, `kori-postgres`, `kori-redis` sur le réseau `kori-net`,
sans port exposé. Images taguées par SHA (`kori-app:<sha>`, `kori-web:<sha>`) pour le
retour arrière. Détails : [`DEPLOIEMENT.md`](DEPLOIEMENT.md).

## Qualité

- Pint (PSR-12 + règles Laravel), PHPStan/Larastan niveau 6, ESLint + Prettier, `vue-tsc --noEmit`.
- Pest : `tests/Unit`, `tests/Feature`, `tests/Feature/Isolation`.
- Playwright : `tests/e2e`, projets `desktop` (1280×800), `tablet` (iPad Mini) et `mobile` (Pixel 7),
  fixture `consoleGuard` qui fait échouer un test à la moindre erreur console.
- Données e2e : `php artisan kori:e2e-seed` (base dédiée `kori_e2e`).
