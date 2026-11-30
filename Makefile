.DEFAULT_GOAL := help
COMPOSE := docker compose --env-file .env.docker
MS_COMPOSE := docker compose -f docker-compose.microservices.yml --env-file .env.microservices

.PHONY: help setup dev test lint fix build up down logs ps sync migrate shell services-test ms-up ms-down ms-logs ms-ps ms-admin ms-scale tf-validate

help: ## Show available targets
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

## ---- Local development ----
setup: ## Install deps, create .env, migrate, build assets
	composer install
	[ -f .env ] || cp .env.example .env
	php artisan key:generate
	php artisan migrate
	npm ci && npm run build

dev: ## Run Laravel server + Vite dev server
	composer run dev

test: ## Run PHPUnit suite
	php artisan test

lint: ## Check code style (Pint)
	vendor/bin/pint --test

fix: ## Fix code style (Pint)
	vendor/bin/pint

## ---- Containers ----
build: ## Build the production image
	$(COMPOSE) build

up: ## Start the stack (app, scheduler, mysql)
	$(COMPOSE) up -d

down: ## Stop the stack
	$(COMPOSE) down

logs: ## Tail container logs
	$(COMPOSE) logs -f --tail=100

ps: ## Show container status
	$(COMPOSE) ps

sync: ## Trigger an air-quality sync in the app container
	$(COMPOSE) exec app php artisan atmos:sync

migrate: ## Run migrations in the app container
	$(COMPOSE) exec app php artisan migrate --force

shell: ## Open a shell in the app container
	$(COMPOSE) exec app sh

## ---- Microservices ----
services-test: ## Type-check and test the NestJS services
	cd services && npm ci && npm run typecheck && npm test

ms-up: ## Build and start the microservice stack (gateway on :8080)
	$(MS_COMPOSE) up -d --build

ms-down: ## Stop the microservice stack
	$(MS_COMPOSE) down

ms-logs: ## Tail microservice logs
	$(MS_COMPOSE) logs -f --tail=100

ms-ps: ## Show microservice container status
	$(MS_COMPOSE) ps

ms-admin: ## Create an admin in the core service (make ms-admin EMAIL=you@example.com)
	$(MS_COMPOSE) exec core php artisan atmos:admin $(EMAIL)

ms-scale: ## Scale the queue processor (make ms-scale N=3)
	$(MS_COMPOSE) up -d --scale processor=$(N)

tf-validate: ## Validate both Terraform stacks
	cd infra/terraform/azure && terraform init -backend=false -input=false && terraform validate
	cd infra/terraform/aws && terraform init -backend=false -input=false && terraform validate
