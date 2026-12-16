# Recette finale — checklist avant validation d’un lot

Document court, factuel. Une fonctionnalité n’est **jamais** déclarée validée sans preuve d’exécution (log CI ou sortie `verify-server`). Voir aussi `docs/DEPLOIEMENT.md`, `docs/TESTS.md`, `CLAUDE.md` §7.

## Prérequis

- [ ] Tip du lot sur branche `lot-NN` (pas de force-push).
- [ ] CI GitHub verte : Qualité (LOOP 1), Playwright (LOOP 2), Tests backend (LOOP 3), Recette Docker.
- [ ] Secrets `STAGING_*` présents dans l’env GitHub **`recette`** (sinon deploy = no-op).

## Sur le code (local / CI)

- [ ] `make verify-fast` vert sur les fichiers touchés.
- [ ] `make verify-feature` vert (Pest Feature + Playwright desktop/mobile).
- [ ] `make verify` vert avant livraison.
- [ ] Si marketing/landing : `make verify-marketing` vert.
- [ ] Si UI : `make verify-ui` vert.
- [ ] Scénarios du lot référencés `[SC-LL-nn]` et couverts (`scripts/check-scenarios.mjs` via `make verify`).
- [ ] Règles métier ajoutées dans `docs/REGLES.md` si nouvelles.

## Sur la recette VPS

- [ ] `make deploy-staging REF=<sha>` (ou workflow `deploy-staging.yml`) exécuté **réellement**.
- [ ] `make verify-server` vert ; conserver la sortie / log CI.
- [ ] Isolation respectée : uniquement `docker compose -p kori` ; pas de wipe de la base `kori`.
- [ ] Préprod HTTPS (si dans le périmètre) : site public sans Basic Auth ; smoke `make smoke-preprod-https` + `make smoke-preprod-landing` (sans `-u`).
- [ ] Route `/` : landing `SiteController@home` pour anonyme (pas de redirect login involontaire).

## Après validation

- [ ] `docs/ETAT.md` mis à jour (SHA tip, PR, preuves).
- [ ] `docs/HANDOVER.md` / `docs/AUTONOMOUS-TASKS.json` mis à jour si mission autonome.
- [ ] Pas de merge `main` / prod sans go produit explicite.
