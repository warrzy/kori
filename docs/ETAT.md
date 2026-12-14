# État d'avancement KORI

_Mis à jour le 14/12/2026._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01 — Socle technique, caisses et sessions** |
| Statut | Code complet, **vérification backend bloquée** (voir Blocages) |
| Lot suivant | LOT 02 — en attente de la validation du LOT 01 (ne pas démarrer) |

## LOT 01 — avancement

| Domaine | Code | Vérifié |
|---|---|---|
| Cadrage (CLAUDE.md, REGLES, LOTS ×13, ARCHITECTURE, scénarios) | ✅ | ✅ |
| Architecture modulaire, registre `config/kori.php` | ✅ | ⏳ backend |
| Multi-entreprises, scope global, FK composites, index partiel | ✅ | ⏳ backend |
| Authentification, inscription, mot de passe, profil | ✅ | ⏳ backend |
| Paramètres entreprise, verrou de devise (R-ENT-04) | ✅ | ⏳ backend |
| Membres et rôles (R-ROL-01 à 06) | ✅ | ⏳ backend |
| Caisses, affectations (R-CAI-01 à 05) | ✅ | ⏳ backend |
| Sessions : ouverture, billetage, écarts, clôture, validation (R-SES-01 à 11) | ✅ | ⏳ backend |
| Journal d'audit, tableau de bord | ✅ | ⏳ backend |
| Frontend Vue 3 / TS (17 pages, composants, responsive) | ✅ | ✅ vue-tsc, ESLint, Prettier, build |
| Tests unitaires frontend (Vitest) | ✅ | ✅ 7/7 |
| Tests Pest (unitaires, feature, isolation, architecture) | ✅ 89 tests (plus avec les jeux de données) | ⏳ non exécutés |
| Tests Playwright (desktop + mobile) | ✅ 34 cas | ⏳ non exécutés (pas de backend) |
| Couverture des scénarios SC-01-01 à SC-01-18 | ✅ | ✅ `check-scenarios` |
| Makefile, `scripts/kori.ps1`, hook Claude, CI GitHub, Docker | ✅ | ⚠ partiel (voir ci-dessous) |

## Résultats des vérifications exécutées

| Vérification | Résultat |
|---|---|
| `php -l` sur tous les fichiers PHP | ✅ 0 erreur |
| `vue-tsc --noEmit` | ✅ |
| ESLint (`resources/js`, `tests/e2e`) | ✅ 0 erreur |
| Prettier | ✅ |
| Vitest | ✅ 7 tests |
| `vite build` (production) | ✅ |
| `playwright test --list` | ✅ 34 tests résolus |
| `node scripts/check-scenarios.mjs` | ✅ 18/18 scénarios référencés |
| `tsc` (config e2e) | ✅ |
| Pint, PHPStan, Pest, migrations, Playwright | ⏳ bloqués : pas de `vendor/` |

## Blocages

1. **Packagist inaccessible depuis l'environnement de développement** (`repo.packagist.org`
   refusé par le proxy réseau). `composer install` est impossible : Laravel, Inertia, Pest,
   PHPStan ne sont pas installés, donc aucune exécution backend (Pest, PHPStan, Pint,
   migrations, serveur pour Playwright). Le contournement par miroir GitHub a été refusé
   et abandonné. **Action : autoriser `repo.packagist.org` et `packagist.org`, puis relancer `make verify`.**
2. **Docker** : le démon n'est pas disponible dans l'environnement ; `Dockerfile` et
   `docker-compose.yml` sont écrits mais non testés.
3. **composer.lock absent** : il sera généré au premier `composer install`, à committer ensuite.
4. **PowerShell** : `scripts/kori.ps1` écrit mais non exécuté (pas de `pwsh` disponible).

## Points à surveiller à la première exécution backend

- Compatibilité des versions avec Laravel 13 : `inertiajs/inertia-laravel ^2.0`,
  `tightenco/ziggy ^2.5`, `larastan/larastan ^3.0`, `pestphp/pest ^4.0`. Ajuster les contraintes si Composer refuse.
- PHPStan niveau 6 : premiers rapports probables sur des génériques Eloquent.
- Mode strict Eloquent (`Model::shouldBeStrict`) actif hors production : toute
  lecture paresseuse dans une boucle lèvera une exception (volontaire).
- `@inertiajs/vue3` est en 2.x pour rester aligné avec `inertia-laravel` 2.x.

## Bugs corrigés pendant le lot

- Ordre des middlewares : la liaison des modèles de route s'exécutait avant la résolution
  de l'entreprise active → 404 systématique. Corrigé par la priorité `EnsureCurrentCompany` avant `SubstituteBindings`.
- Données partagées Inertia évaluées avant le middleware `company` → entreprise absente des props.
  Corrigé par une évaluation paresseuse.
- Test d'architecture qui chargeait les fichiers `routes.php` des modules (ré-enregistrement de routes) → limité aux dossiers `Models`.
- Couplage Tenancy → Cash (verrou de devise) remplacé par le contrat `CurrencyChangeGuard` et l'événement `CompanyCurrencyChanged`.

## Dette technique / décisions

- Pas de suppression de caisse au LOT 01 (désactivation uniquement, R-CAI-06 garanti par FK `restrict`).
- E-mails envoyés via le mailer `log` en local ; le transport réel est prévu au LOT 13.
- La table `company_user` (Membership) est la seule exception documentée au trait `BelongsToCompany`.
