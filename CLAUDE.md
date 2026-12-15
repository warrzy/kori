# CLAUDE.md — Instructions permanentes du projet KORI

Ce fichier est lu au début de chaque session de développement assisté.
Il prime sur toute habitude par défaut. En cas de conflit avec une demande
ponctuelle, demander confirmation avant d'enfreindre une règle marquée **[BLOQUANT]**.

## 1. Le produit

**KORI CAISSE** est un SaaS de **gestion de caisse** pour les entreprises d'Afrique de
l'Ouest et Centrale, conçu pour l'espace **OHADA** (référentiel SYSCOHADA révisé
visé aux lots comptables). Nom affiché : **KORI CAISSE**. Design system émeraude
(`#0F766E` / `#115E59` / `#CCFBF1`, fond `#F8FAFC`, Plus Jakarta Sans, Lucide) —
à conserver. Logo centralisé : `resources/js/Components/ui/BrandLogo.vue`.
Il évoluera vers la gestion commerciale, la comptabilité SYSCOHADA, le Mobile
Money, les stocks et le fonctionnement hors connexion (voir `docs/LOTS.md`).

Documents de référence, à lire avant toute modification importante :

| Fichier | Rôle |
|---|---|
| `docs/LOTS.md` | Roadmap des 13 lots, périmètre et critères d'acceptation |
| `docs/REGLES.md` | Règles métier numérotées (`R-xxx-nn`) — source de vérité fonctionnelle |
| `docs/ARCHITECTURE.md` | Architecture modulaire, conventions, points d'extension |
| `docs/ETAT.md` | État d'avancement réel, blocages, dette technique |
| `contracts/scenarios.json` | Scénarios fonctionnels testables (`SC-LL-nn`) |
| `PROMPT-01.md` | Brief d'exécution du LOT 01 |
| `docs/DEPLOIEMENT.md` | Recette VPS : architecture serveur, déploiement, sauvegardes, retour arrière |
| `docs/TESTS.md` | Stratégie de tests et lieux d'exécution |
| `docs/ROADMAP.md` | Processus de livraison et calendrier des lots |

## 2. Règles de travail [BLOQUANT]

1. **Un lot à la fois.** Ne jamais commencer le lot N+1 sans validation explicite
   du propriétaire du produit. Le lot en cours est indiqué dans `docs/ETAT.md`.
2. **Ne jamais désactiver, ignorer, marquer `skip` ou affaiblir un test** pour
   obtenir un succès. Pas de `@phpstan-ignore` ni de `// @ts-ignore` sans
   justification écrite sur la même ligne et validation humaine.
3. **Cause racine d'abord.** Sur un échec : identifier la cause → corriger →
   relancer les tests → vérifier les régressions → recommencer (voir §5).
4. **Isolation des entreprises.** Toute table métier porte `company_id` et tout
   modèle métier utilise le trait `BelongsToCompany`. Aucune requête ne doit
   pouvoir lire ou écrire les données d'une autre entreprise. Chaque nouvelle
   entité ajoute un test d'isolation.
5. **Argent.** Montants stockés en **entiers (unités mineures)** dans des colonnes
   `bigint`, jamais en `float`. Toujours accompagnés d'une devise (`Currency`).
   Calculs via `App\Modules\Core\Support\Money`.
6. **Traçabilité.** Toute action qui modifie une donnée de caisse est journalisée
   (`AuditLogger`). Une session validée est **immuable**.
7. **Règles métier = `docs/REGLES.md`.** Toute nouvelle règle y est ajoutée avec
   un identifiant, puis référencée dans le code (commentaire `R-xxx-nn`) et
   couverte par un test.
8. **Mettre à jour `docs/ETAT.md`** à la fin de chaque session de travail.
9. Ne jamais committer de secret (`.env`, clés, jetons, IP/identifiants SSH, mots de passe de recette).
10. **Recette VPS obligatoire.** Tout lot est déployé sur l'environnement de recette VPS
    (`make deploy-staging`) et `make verify-server` doit y être vert **avant** sa validation
    technique. Une fonctionnalité n'est jamais déclarée validée sans preuve d'exécution
    (log CI ou sortie de `verify-server`). Préprod HTTPS : `deploy/setup-preprod-https.sh`
    (domaine `preprod.koricaisse.com`) — ne pas régénérer `APP_KEY`, ne pas wipe les volumes.
11. **Protection du serveur.** Le VPS héberge d'autres applications : n'agir que via le
    projet Docker `kori` (`docker compose -p kori`), ne jamais supprimer/redémarrer d'autres
    conteneurs, ne jamais réinitialiser la base `kori` de recette (seules `kori_test` et
    `kori_e2e` le sont), sauvegarder avant toute migration (fait par `deploy.sh`).
    Ne pas modifier les vhosts Nginx des autres apps (tme-machinery, wendyam-finance, etc.).
12. **Git.** Pas de force push. `lot-NN` pour le développement, `main` pour les versions validées.

## 3. Langues et conventions

- **Interface utilisateur : 100 % français** (libellés, messages, validations,
  e-mails, erreurs). Formats : `fr-FR`, montants `1 250 000 FCFA`, dates `14/12/2026`.
- **Code : anglais** (classes, méthodes, variables, colonnes, routes).
  Les noms de routes sont en anglais (`cash.registers.index`), les URL en
  français (`/caisses`, `/sessions`).
- **Documentation et commits : français.** Commits au format
  `type(module): message` — `feat(caisse): ouverture de session avec billetage`.
- PHP : PSR-12 via Laravel Pint, `declare(strict_types=1);` dans tout nouveau fichier.
- TypeScript strict, Vue 3 `<script setup lang="ts">`, Composition API uniquement.
- Pas de logique métier dans les contrôleurs : contrôleur → FormRequest →
  Action (`app/Modules/*/Actions`) → Modèle. Autorisations via Policies.

## 4. Architecture (résumé)

```
app/Modules/
  Core/        noyau partagé : Money, Currency, audit, tenancy, permissions
  Tenancy/     entreprises, membres, sélection de l'entreprise courante
  Identity/    authentification, profil
  Cash/        caisses, sessions de caisse (LOT 01)
  (Sales, Accounting, MobileMoney, Inventory, Sync… lots suivants)
resources/js/
  Pages/<Module>/…   Components/ui/…   Composables/…   types/…
```

Chaque module expose un `ServiceProvider` (déclaré dans `config/kori.php`) et
un fichier `routes.php`. Les modules communiquent par **événements de domaine**
(`app/Modules/*/Events`) et par **contrats** (`app/Modules/Core/Contracts`),
jamais en lisant directement les tables d'un autre module.
Détails : `docs/ARCHITECTURE.md`.

## 5. Les trois boucles de vérification

### LOOP 1 — Vérification rapide (après chaque modification)
`make verify-fast` (Windows : `.\scripts\kori.ps1 verify-fast`)
- Formatage (Pint, Prettier) avec correction automatique
- Syntaxe et typage (`php -l`, PHPStan sur les fichiers modifiés, `vue-tsc`)
- ESLint
- Tests Pest ciblés sur les fichiers modifiés (`--dirty`)

Un hook Claude Code (`.claude/settings.json`) formate automatiquement chaque
fichier PHP/TS/Vue modifié.

### LOOP 2 — Vérification fonctionnelle (après chaque fonctionnalité)
`make verify-feature`
- Tests Pest Feature complets (formulaires, permissions, base de données)
- Tests Playwright desktop **et** mobile (`tests/e2e`) : formulaires, boutons,
  navigation, **aucune erreur console** (fixture `consoleGuard`), permissions

### LOOP 3 — Vérification globale (avant livraison)
`make verify`
- `composer validate`, Pint, PHPStan niveau max configuré, ESLint, `vue-tsc`
- Suite Pest complète (Unit, Feature, Isolation) sur PostgreSQL de test
- `migrate:fresh` + `migrate:rollback` sur la base de test
- Build de production Vite
- Playwright complet
- Contrôle de couverture des scénarios (`scripts/check-scenarios.mjs`)

### LOOP 9 — UI/UX visuelle
`make verify-ui` (Windows : `.\scripts\kori.ps1 verify-ui`)
- Tokens design (émeraude, Plus Jakarta Sans), ESLint, Prettier, `vue-tsc`, Vitest
- Playwright UI (dont captures LOT 01.3)

### En cas d'erreur
1. Lire l'erreur complète, reproduire localement.
2. Identifier la **cause racine** (pas le symptôme).
3. Corriger le code (pas le test, sauf si le test est faux — le justifier).
4. Relancer la boucle concernée, puis LOOP 1 sur le reste du projet.
5. Si l'erreur persiste après 3 tentatives différentes : consigner dans
   `docs/ETAT.md` (section Blocages) et le signaler.

## 6. Commandes

| Commande | Rôle |
|---|---|
| `make setup` | Installation complète (dépendances, .env, clé, base, build) |
| `make doctor` | Diagnostic de l'environnement |
| `make dev` | Serveur Laravel + Vite |
| `make verify-fast` | LOOP 1 |
| `make verify-feature` | LOOP 2 |
| `make verify` | LOOP 3 |
| `make verify-ui` | LOOP 9 — UI/UX (tokens, lint front, e2e) |
| `make verify-marketing` | LOOP 10 — site commercial (routes, SEO, Pest, e2e) |
| `make test` | Tests backend + e2e |
| `make lint` | Pint + PHPStan + ESLint + vue-tsc |
| `make build` | Build de production |
| `make deploy-staging REF=…` | Déploiement en recette VPS (sauvegarde + retour arrière auto) |
| `make verify-server` | Validation complète sur le VPS |
| `make status` / `make logs` | État et logs de la recette |
| `make backup` / `make rollback` | Sauvegarde / retour à la release précédente |

Équivalents Windows : `.\scripts\kori.ps1 <commande>`.

## 7. Définition de « terminé » pour une fonctionnalité

- Règles métier documentées dans `docs/REGLES.md`
- Scénario(s) dans `contracts/scenarios.json`, référencé(s) dans les tests par `[SC-LL-nn]`
- Tests Pest (unitaires + feature + isolation) et Playwright verts
- Interface en français, responsive (≥ 360 px), accessible (labels, focus)
- `make verify` vert **et CI GitHub verte**
- Déployé en recette VPS, `make verify-server` vert
- `docs/ETAT.md` à jour
