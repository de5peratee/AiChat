# TICKET-001 — Infra: монорепо + Postgres + Redis + docker-compose

```meta
Status: DONE (2026-10-05, стенд зелёный: 6/6 health 200, все healthy)
Sprint: 0
Depends: none
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Поднять всё одной командой: Postgres (pgvector), Redis, все Laravel-сервисы, Reverb, MinIO.

## Бизнес-контекст
Без этого тикета ничего не запускается. Демо-разработчик делает `up + migrate:fresh --seed` и получает рабочий стенд.

## Объём
- Структура монорепо: `/infra/docker-compose.yml`, `/gateway`, `/auth-service`, `/world-service`, `/chat-service`, `/ai-orchestrator`, `/realtime-service`, `/frontend`, `Makefile`, `.env.example` на каждый сервис.
- `infra/docker-compose.yml`:
  - `postgres: image pgvector/pgvector:pg16`, volume `pgdata`, healthcheck `pg_isready`, init-скрипт создаёт БД `auth_db, world_db, chat_db, ai_db` + расширения `pgcrypto, pg_trgm, vector`.
  - `redis:7`, `minio`, `mailhog` (dev-почта).
  - Per-service `php:8.3-fpm` контейнеры (или один базовый образ), `horizon` worker, `reverb`, `frontend :5173`.
- `.env.example` ключи: `DB_CONNECTION=pgsql, DB_HOST=postgres, DB_PORT=5432, DB_DATABASE=<service>_db, DB_USERNAME/DB_PASSWORD, REDIS_HOST, AI_PROVIDER=fake, AI_API_KEY=, AI_MODEL_DEFAULT=gpt-4o-mini, AI_FALLBACK_MODEL=..., LOCATION_CHECK_EVERY=5, LOCATION_CONFIDENCE_MIN=0.75, SUMMARY_EVERY=20, INTERNAL_SECRET=change-me, REVERB_*, S3_* (minio)`.
- `GET /health` в каждом сервисе → `200 {"status":"ok","service":"auth-service"}`.
- `Makefile`: `up/down/logs/ps/test/migrate/seed/shell-<service>`.
- README: запуск за 5 минут.

## Postgres-DDL (init)
```sql
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE EXTENSION IF NOT EXISTS vector;
CREATE DATABASE auth_db; CREATE DATABASE world_db; CREATE DATABASE chat_db; CREATE DATABASE ai_db;
```

## Acceptance Criteria
- [ ] `docker compose -f infra/docker-compose.yml up -d` — все контейнеры healthy.
- [ ] `curl :8080..8085/health` → 200 на каждом.
- [ ] `php artisan migrate:status` выполняется из каждого сервиса (пока пусто, но коннект к своей БД есть).
- [ ] README позволяет поднять стенд с нуля без подсказок.

## Проверки
`docker compose ps` · `curl localhost:8080/health` · `php artisan migrate:status`

## Итог выполнения
- Дата: 2026-10-05. Стенд поднимается одной командой `make up`, все 9 контейнеров healthy.
- Что сделано:
  - `infra/docker-compose.yml`: postgres pgvector:pg16 (8 БД incl. `*_test`), redis:7, mailhog, 6 php-сервисов (единый `infra/php/Dockerfile`, volumes с кодом, healthcheck везде), horizon/worker и frontend за профилями.
  - `infra/postgres/init.sql` создаёт `auth/world/chat/ai_db` + `*_test`; расширения per-DB в миграциях.
  - `.env.example` на каждый сервис (все ключи из AI_WORKFLOW §7), `Makefile` (up/down/logs/ps/test/migrate/seed/shell), `infra/SERVICE_TEMPLATE.yml`, корневой `README.md` (запуск за 5 минут + reconnect-гайд).
  - `GET /health` 200 на 8080–8085, gateway `/health/deep` + `/docs` (Scramble).
- Проверки: `curl :8080..8085/health` → 200 везде; `compose config -q` OK; grep секретов пуст; сквозной smoke register→me через gateway 201/200, guest 401.
- Follow-ups: Laravel 12 вместо 11 (11.x EOL, Composer блокирует advisories); MinIO за профилем `media` (registry не отдаёт образ, нужен к TICKET-005).
