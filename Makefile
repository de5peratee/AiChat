# AI-Chat RPG — Makefile (TICKET-001). Глаголы, одна команда на действие.
COMPOSE := docker compose -f infra/docker-compose.yml
SERVICES := gateway auth-service world-service chat-service ai-orchestrator realtime-service

.PHONY: help up down logs ps test migrate seed shell-gateway shell-auth health config fe-restart

help: ## показать все цели
	@grep -E '^[a-z-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

up: ## поднять весь стенд (postgres+redis+все php-сервисы Sprint 0)
	for s in gateway auth-service realtime-service world-service chat-service ai-orchestrator; do cp -n $$s/.env.example $$s/.env 2>/dev/null; done; true
	$(COMPOSE) up -d --build postgres redis mailhog gateway auth-service realtime-service world-service chat-service ai-orchestrator admin-service

up-all: ## поднять всё включая Sprint 1/2/фронт профили
	$(COMPOSE) --profile sprint1 --profile sprint2 --profile frontend up -d --build

down: ## остановить стенд (данные сохраняются в volumes)
	$(COMPOSE) down

logs: ## логи всех сервисов (f)
	$(COMPOSE) logs -f --tail=100

ps: ## статусы контейнеров
	$(COMPOSE) ps

config: ## валидация compose-файла
	$(COMPOSE) config -q && echo OK

health: ## проверить /health всех Sprint-0 сервисов
	curl -s localhost:8080/health; echo; curl -s localhost:8081/health; echo; curl -s localhost:8095/health; echo

test: ## тесты auth-service (Sprint 0)
	$(COMPOSE) exec auth-service php artisan test

migrate: ## миграции всех сервисов
	for s in $(SERVICES); do docker compose -f infra/docker-compose.yml exec $$s php artisan migrate --force || true; done

seed: ## сиды всех сервисов (идемпотентно: demo-юзеры, миры, демо-чат, балансы)
	@for s in auth-service world-service chat-service ai-orchestrator admin-service; do echo "seeding $$s"; docker compose -f infra/docker-compose.yml exec -T $$s php artisan db:seed --force || exit 1; done

shell-gateway: ## шелл в gateway
	docker compose -f infra/docker-compose.yml exec gateway sh

shell-auth: ## шелл в auth-service
	docker compose -f infra/docker-compose.yml exec auth-service sh

fe-restart: ## перезапуск фронта (нужен после правки tailwind.config.js — Vite перечитывает конфиг только при старте)
	docker compose -f infra/docker-compose.yml --profile frontend restart frontend
