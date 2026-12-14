# KORI — commandes de développement.
# Équivalents Windows : .\scripts\kori.ps1 <commande>
SHELL := /bin/bash
.DEFAULT_GOAL := help
PHP ?= php
NPM ?= npm
TEST_DB ?= kori_test

.PHONY: help setup doctor dev verify-fast verify-feature verify test test-backend test-frontend test-e2e \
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
