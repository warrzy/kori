# KORI

**Gestion de caisse SaaS pour les entreprises de l'espace OHADA**, conforme au
référentiel SYSCOHADA révisé. Interface intégralement en français, pensée pour
le mobile et les connexions lentes.

> État d'avancement : voir [`docs/ETAT.md`](docs/ETAT.md) · Roadmap : [`docs/LOTS.md`](docs/LOTS.md)

## Fonctionnalités (LOT 01)

- Inscription avec création de l'entreprise (17 pays OHADA, devise déduite : XOF, XAF, GNF, KMF, CDF)
- Connexion, mot de passe oublié, profil
- Multi-entreprises avec isolation stricte, changement d'entreprise active
- Membres et rôles : propriétaire, administrateur, gestionnaire, caissier, comptable
- Caisses rattachées à un compte SYSCOHADA de classe 57, affectation des caissiers
- Sessions de caisse : ouverture avec billetage FCFA, écarts d'ouverture et de clôture
  justifiés, validation par un responsable distinct, verrouillage
- Journal d'audit en ajout seul, tableau de bord

## Stack

Laravel 13 · PHP 8.3 · Vue 3 + TypeScript · Inertia 2 · Tailwind CSS 4 · PostgreSQL 16 ·
Pest · PHPStan (Larastan) · Vitest · Playwright · Docker · GitHub Actions

## Démarrage rapide

Prérequis : PHP 8.3 (extensions `pdo_pgsql`, `intl`, `mbstring`, `zip`), Composer,
Node 20.19+, PostgreSQL 16 avec trois bases `kori`, `kori_test`, `kori_e2e`
(utilisateur `kori` / mot de passe `kori` par défaut).

```bash
make doctor      # vérifie l'environnement
make setup       # dépendances, .env, clé, migrations + données de démo, build
make dev         # http://localhost:8000
```

Windows PowerShell : `.\scripts\kori.ps1 doctor`, `.\scripts\kori.ps1 setup`, `.\scripts\kori.ps1 dev`.

Avec Docker : `make docker-up` (application sur :8000, Vite sur :5173, PostgreSQL sur :5432),
puis `docker compose exec app make setup`.

### Comptes de démonstration

Mot de passe commun en local et en tests : `Kori2026!`. En recette VPS, le mot de passe est
aléatoire (`/var/www/kori/.recette-credentials` sur le serveur).

| E-mail | Rôle | Entreprise |
|---|---|---|
| proprietaire@kori.test | Propriétaire | Boutique Kori Ouaga + Kori Bobo SARL |
| gestionnaire@kori.test | Gestionnaire | Boutique Kori Ouaga |
| caissier@kori.test | Caissier (CAISSE-01) | Boutique Kori Ouaga |
| comptable@kori.test | Comptable | Boutique Kori Ouaga |
| bobo@kori.test | Propriétaire | Kori Bobo SARL |

## Qualité : les trois boucles (Makefile / CI)

| Boucle | Commande | Contenu |
|---|---|---|
| LOOP 1 | `make verify-fast` | Pint, Prettier, ESLint (corrections auto), `php -l`, PHPStan, vue-tsc, Pest `--dirty`, Vitest |
| LOOP 2 | `make verify-feature` | Pest Feature + Playwright desktop et mobile, garde « aucune erreur console » |
| LOOP 3 | `make verify` | Lint complet, migrations fresh/rollback, Pest complet, build, Playwright, couverture des scénarios |

Autres commandes : `make test`, `make lint`, `make format`, `make build`, `make scenarios`.
Playwright avec le Chrome installé : `PW_CHANNEL=chrome npm run test:e2e`.

## Organisation

```
app/Modules/            monolithe modulaire (Core, Tenancy, Identity, Cash, Dashboard, Audit)
resources/js/           Vue 3 + TypeScript (Pages, Components, Layouts, composables)
tests/Unit|Feature/     Pest (dont tests d'isolation et d'architecture)
tests/e2e/              Playwright
contracts/scenarios.json  scénarios fonctionnels SC-LL-nn
docs/                   règles métier, roadmap, architecture, état
```

## Recette (VPS)

Déploiement, accès par tunnel SSH, sauvegardes et retour arrière :
[`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md). Raccourcis : `make server-audit`,
`make server-bootstrap`, `make deploy-staging`, `make verify-server`, `make status`,
`make logs`, `make backup`, `make rollback`, `make tunnel` (Windows : `.\scripts\kori.ps1 <commande>`).

Tests : [`docs/TESTS.md`](docs/TESTS.md) · Roadmap : [`docs/ROADMAP.md`](docs/ROADMAP.md).

Instructions permanentes pour le développement assisté : [`CLAUDE.md`](CLAUDE.md).
