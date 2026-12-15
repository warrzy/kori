# État d'avancement KORI

_Mis à jour le 15/12/2026._

| Élément | Valeur |
|---|---|
| Lot en cours | **LOT 01 — Socle technique, caisses et sessions** |
| Périmètre fonctionnel | Validé par le propriétaire du produit (15/12/2026) |
| Validation technique | Verte en CI (LOOP 1/2/3) et en recette Docker rejouée en CI (commit `31db350`) ; **déploiement sur le VPS à exécuter** (voir Blocages) |
| Branche / dépôt | `lot-01` sur `github.com/warrzy/kori` (`main` réservée aux versions validées) |
| Lot suivant | LOT 02 — ne pas démarrer avant validation technique sur VPS et validation métier |

## Preuves d'exécution (GitHub Actions, workflow « CI »)

| Boucle | Job | Contenu | Résultat |
|---|---|---|---|
| LOOP 1 | Qualité | composer validate, Pint, PHPStan/Larastan niv. 6, ESLint, Prettier, vue-tsc, Vitest (9), build Vite, couverture des 18 scénarios | ✅ |
| LOOP 3 | Tests backend + migrations | `migrate:fresh` → `migrate:rollback` → `migrate --seed` (PostgreSQL 16), Pest | ✅ 140 tests, 824 assertions |
| LOOP 2 | Playwright | desktop 1280×800, tablette iPad Mini, mobile Pixel 7 ; garde console / HTTP 5xx | ✅ 51 tests |
| Recette | Recette Docker | mêmes scripts que le VPS : `deploy.sh` (build, migrations, santé), DemoSeeder, Nginx, `verify-server.sh` (Pint, PHPStan, migrations `kori_test`, Pest, Playwright conteneurisé sur `kori_e2e`, logs), sauvegarde | ✅ 12/12 contrôles — Pest 140/140, Playwright 51/51, 6 conteneurs actifs |

Versions verrouillées : Laravel 13.46.0, inertia-laravel 2.0.28, Ziggy 2.7.0, Pest 4.7.8,
PHPUnit 12.5.33, Larastan 3.16.0, PHPStan 2.4.0, Pint 1.32.4 ; Vue 3.5, @inertiajs/vue3 2.3,
TypeScript 5.9, Vite 8.4, Tailwind 4.3, Vitest 5.1, Playwright 1.66. PHP 8.3, PostgreSQL 16, Redis 7.

## Bugs identifiés et corrigés lors de la première exécution réelle

| # | Bug | Cause racine | Correction |
|---|---|---|---|
| 1 | HTTP 500 : connexion, paramètres, membres, clôture, validation | `AuditLogger` lisait l'attribut absent `label` ; en mode Eloquent strict → exception, transaction annulée | Lecture des seuls attributs chargés |
| 2 | Règles de validation révélées à un non-autorisé (302 au lieu de 403) | Autorisation après validation du FormRequest | `authorize()` des FormRequest de caisse |
| 3 | Toutes les pages en 500 en e2e | `APP_ENV=local` dans `.env.e2e` : le serveur enfant chargeait `.env` | `APP_ENV=e2e` + `env` du webServer |
| 4 | Ouverture de session impossible en HTTP hors localhost (`TypeError`) | `crypto.randomUUID()` réservé aux contextes sécurisés | Repli `crypto.getRandomValues()` + tests |
| 5 | « Mot de passe oublié » en 429 après des inscriptions | `throttle:N,1` partage un compteur par IP entre routes | Limiteurs nommés indépendants + tests |
| 6 | Bouton du menu mobile masqué par le voile ; écouteur jamais retiré | z-index ; `router.on` sans nettoyage | Corrigés |
| 7 | Secrets potentiellement copiés dans l'image Docker | `.env` absent de `.dockerignore` | Exclusion `.env*`, sauvegardes, identifiants |
| 8 | Avertissements dotenv dans le conteneur | aucun `.env` (config par variables) | `.env` vide dans l'image |
| 9 | Serveur e2e conteneurisé en 500 (`MissingAppKeyException`) | `artisan serve` retire les variables pour relire `.env` | `--no-reload` |
| 10 | Tests Pest en 429 dans le conteneur | variables Docker dans `$_SERVER` prioritaires sur `phpunit.xml` → cache Redis partagé | `<env>`/`<server>` `force="true"` |
| — | Tests corrigés (justifiés, sans affaiblir) | données invalides, sélecteurs ambigus, attente de navigation, `value()` qui applique les casts | — |
| — | Qualité | 30 écarts Pint, 6 erreurs PHPStan (génériques Eloquent, Closure, Scope) | — |

## Blocages

1. **SSH vers le VPS impossible depuis l'environnement de Claude** (port 22 sortant refusé,
   pas de client SSH) : déploiement sur `147.79.118.212` **non exécuté** par Claude, audit serveur non
   réalisé. Procédure prête (`docs/DEPLOIEMENT.md`) : `.\scripts\kori.ps1 server-audit`
   → `server-bootstrap` → `verify-server`, ou GitHub Actions après configuration des secrets `STAGING_*`.
2. Packagist et artefacts GitHub inaccessibles depuis l'environnement de Claude : installation et tests
   exécutés dans GitHub Actions, dont les logs servent de preuve.
3. Pas d'URL de recette tant que le déploiement n'est pas fait ; accès prévu par tunnel SSH
   (http://localhost:8080). Téléphone : Tailscale ou domaine + HTTPS (DEPLOIEMENT.md §4).

## Points de vigilance

- `vm.overcommit_memory` non activé sur l'hôte : avertissement Redis sans impact en recette.
- Le profil e2e du VPS installe `node_modules` dans `/var/www/kori` (ignoré par Git).
- `main` n'existe pas encore : à créer par fusion de `lot-01` après validation.

## Dette technique / décisions

- Pas de suppression de caisse au LOT 01 (désactivation uniquement, FK `restrict`).
- E-mails via le mailer `log` en recette ; transport réel au LOT 13.
- `company_user` (Membership) : seule exception documentée au trait `BelongsToCompany`.
- Image de recette avec dépendances de développement (tests sur le VPS) ; image de production au LOT 13.
