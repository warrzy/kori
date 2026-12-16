# KORI — commandes de développement.
# Équivalents Windows : .\scripts\kori.ps1 <commande>
SHELL := /bin/bash
.DEFAULT_GOAL := help
PHP ?= php
NPM ?= npm
TEST_DB ?= kori_test

.PHONY: deploy-staging verify-server verify-e2e-vps logs backup rollback status server-audit server-bootstrap
.PHONY: setup-preprod-https smoke-preprod-https smoke-preprod-landing smoke-preprod-security
.PHONY: help setup doctor dev verify-fast verify-feature verify verify-ui verify-marketing verify-mail test test-backend test-frontend test-e2e \
        lint format build db-test migrations-check scenarios docker-up docker-down

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

setup: ## Installation complète (dépendances, .env, clé, bases, build)
	composer install --no-interaction
	@[ -f .env ] || cp .env.example .env
	@[ -f .env.e2e ] || cp .env.e2e.example .env.e2e
	@grep -q '^APP_KEY=base64' .env || $(PHP) artisan key:generate
	$(NPM) ci
	$(NPM) exec playwright install chromium || echo "⚠ Navigateur Playwright non installé (utiliser PW_CHANNEL=chrome)"
	$(PHP) artisan migrate --seed --force
	$(NPM) run build

doctor: ## Diagnostic de l'environnement
	@bash scripts/doctor.sh

dev: ## Serveur Laravel + Vite
	npx --yes concurrently -n php,vite -c blue,green "$(PHP) artisan serve" "$(NPM) run dev"

verify-fast: ## LOOP 1 — vérification rapide des fichiers modifiés (avec correction)
	@bash scripts/verify-fast.sh

verify-feature: ## LOOP 2 — tests fonctionnels (Pest Feature + Playwright desktop/mobile)
	$(PHP) artisan test --testsuite=Feature --compact
	$(NPM) run test:e2e

verify: ## LOOP 3 — vérification globale avant livraison
	composer validate --strict
	$(MAKE) lint
	$(NPM) run test:unit
	$(MAKE) migrations-check
	$(MAKE) test-backend
	$(MAKE) build
	$(NPM) run test:e2e
	$(MAKE) scenarios
	@echo -e "\033[32m✓ LOOP 3 : livraison possible\033[0m"

verify-ui: ## LOOP 9 — vérification UI/UX (tokens, lint front, typecheck, e2e)
	@bash scripts/verify-ui.sh

verify-marketing: ## LOOP 10 — site commercial (routes, SEO, Pest marketing, e2e)
	@bash scripts/verify-marketing.sh

verify-mail: ## LOOP 07 — messagerie SMTP sandbox (Mailpit / Pest Messaging)
	@bash scripts/verify-mail.sh

test: test-backend test-frontend test-e2e ## Tous les tests

test-backend: ## Suite Pest complète (Unit, Feature, isolation) sur PostgreSQL
	$(PHP) artisan test --compact

test-frontend: ## Tests unitaires Vitest
	$(NPM) run test:unit

test-e2e: ## Tests Playwright (desktop + mobile)
	$(NPM) run test:e2e

lint: ## Pint + PHPStan + ESLint + Prettier + vue-tsc
	vendor/bin/pint --test
	vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	$(NPM) run lint
	$(NPM) run format:check
	$(NPM) run typecheck

format: ## Formate tout le code
	vendor/bin/pint
	$(NPM) run format
	$(NPM) run lint:fix

build: ## Build de production
	$(NPM) run build

migrations-check: ## Migrations fresh + rollback complet + fresh sur la base de test
	DB_DATABASE=$(TEST_DB) $(PHP) artisan migrate:fresh --force
	DB_DATABASE=$(TEST_DB) $(PHP) artisan migrate:rollback --force
	DB_DATABASE=$(TEST_DB) $(PHP) artisan migrate --force --seed

scenarios: ## Contrôle de couverture des scénarios du lot
	node scripts/check-scenarios.mjs

docker-up: ## Démarre l'environnement Docker (app + PostgreSQL)
	docker compose up -d --build

docker-down: ## Arrête l'environnement Docker
	docker compose down

# ---------------------------------------------------------------------------
# Recette VPS — commandes exécutées à distance par SSH.
# Cible SSH : variable KORI_SSH ou fichier local deploy/target.local (non versionné),
# ex. : echo "root@147.79.118.212" > deploy/target.local
# Les scripts distants n'agissent que sur le projet Docker « kori » (/var/www/kori).
# ---------------------------------------------------------------------------
KORI_SSH ?= $(shell cat deploy/target.local 2>/dev/null)
KORI_REMOTE_DIR ?= /var/www/kori
REF ?= lot-01
REMOTE = ssh -o BatchMode=yes $(KORI_SSH)
AS_KORI = cd $(KORI_REMOTE_DIR) && sudo -u kori -H

check-target:
	@[ -n "$(KORI_SSH)" ] || { echo "Définir KORI_SSH=utilisateur@hôte ou créer deploy/target.local"; exit 1; }

server-audit: check-target ## Audit du VPS en lecture seule
	$(REMOTE) 'bash -s' < deploy/server-audit.sh

server-bootstrap: check-target ## Première installation de la recette (root, une fois)
	$(REMOTE) "test -d $(KORI_REMOTE_DIR)/.git || git clone --branch $(REF) https://github.com/warrzy/kori.git $(KORI_REMOTE_DIR); bash $(KORI_REMOTE_DIR)/deploy/bootstrap.sh"

deploy-staging: check-target ## Déploie REF (branche ou SHA) en recette avec sauvegarde préalable
	$(REMOTE) "$(AS_KORI) bash deploy/deploy.sh $(REF)"

verify-server: check-target ## Validation complète sur le VPS (Pint, PHPStan, Pest, Playwright)
	$(REMOTE) "$(AS_KORI) bash deploy/verify-server.sh"

# Playwright seul sur le VPS (kori_e2e). Ex. : make verify-e2e-vps GREP='SC-01-02' PROJECT=desktop
GREP ?=
PROJECT ?=
verify-e2e-vps: check-target ## Playwright VPS seul (GREP=… PROJECT=desktop|tablet|mobile)
	$(REMOTE) "$(AS_KORI) bash deploy/verify-e2e.sh $(if $(GREP),--grep $(GREP),) $(if $(PROJECT),--project $(PROJECT),)"

setup-preprod-https: check-target ## Bascule HTTPS préprod (root sur le VPS, idempotent)
	$(REMOTE) "cd $(KORI_REMOTE_DIR) && sudo -E bash deploy/setup-preprod-https.sh"

smoke-preprod-https: ## Smokes HTTPS publics (sans Basic Auth)
	bash deploy/smoke-preprod-https.sh

smoke-preprod-landing: ## Prouve / = Marketing/Site/Home (public, sans -u)
	bash deploy/smoke-preprod-landing.sh

smoke-preprod-security: ## Smokes sécurité publique (debug, ports, MDP démo historique)
	bash deploy/smoke-preprod-security.sh

logs: check-target ## Logs de la recette (SERVICE=kori-app pour filtrer, ERRORS=1 pour les erreurs)
	$(REMOTE) -t "$(AS_KORI) bash deploy/logs.sh $(SERVICE) $(if $(ERRORS),--errors,)"

backup: check-target ## Sauvegarde de la base de recette
	$(REMOTE) "$(AS_KORI) bash deploy/backup.sh manuel"

rollback: check-target ## Retour à la release précédente (WITH_DB=1 pour restaurer la base)
	$(REMOTE) "$(AS_KORI) bash deploy/rollback.sh $(if $(WITH_DB),--with-db,)"

status: check-target ## État des conteneurs, santé, ressources
	$(REMOTE) "$(AS_KORI) bash deploy/status.sh"

tunnel: check-target ## Ouvre un tunnel vers la recette : http://localhost:8080
	ssh -N -L 8080:127.0.0.1:$${KORI_HTTP_PORT:-8080} $(KORI_SSH)
