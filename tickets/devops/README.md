# Роль: DevOps / Infra — README

## Зона ответственности
Тикеты: `TICKET-001` (монорепо + Postgres + docker-compose), `TICKET-004` (Reverb-каркас + контракт событий).
Твой результат: любой разработчик клонирует репо, выполняет 2 команды — и у него рабочий стенд.
Если стенд «работает только у тебя» — тикет не закрыт.

## Тикеты папки
- `TICKET-001.md` — структура монорепо, `infra/docker-compose.yml`, Makefile, `.env.example`, `/health`
- `TICKET-004.md` — Reverb, каналы `private-chat.*` / `private-world.*`, события-заглушки, `useEcho`-заготовка

## Как вести разработку (обязательный регламент роли)

### Красиво (читаемая инфраструктура)
- Compose-файл читается сверху вниз как история: сети → данные (postgres/redis) → приложения → наблюдаемость.
  Сервисы сгруппированы комментариями-разделителями, у каждого — `container_name`, `restart: unless-stopped`, `healthcheck`.
- Makefile — глаголы, а не аббревиатуры: `up/down/logs/ps/test/migrate/seed`, у каждой цели однострочный `## комментарий`
  (виден в `make help`). Магических чисел нет: порты/имена БД — через переменные с дефолтами.
- Антипример: `sleep 10` перед миграциями, захардкоженные IP, три разных способа запуска в трёх местах README.

### Безопасно
- Секреты только из env; в репо — только `.env.example`. Перед Done: `grep -riE "sk-[a-z0-9]{10,}|AKIA[0-9A-Z]{16}|BEGIN .*PRIVATE KEY" infra/ --include="*.yml" --include="*.env*" --include="*.md"` — пусто.
- Внутренние HTTP-ручки сервисов слушают только внутреннюю сеть (не проброшены на хост); наружу торчат только gateway (8080), фронт (5173) и Reverb.
- Postgres: отдельный пользователь на сервис с правами только на свою БД; суперюзер — только для init-скрипта.
  Дефолтные пароли из `.env.example` (`change-me`) падают на `docker compose up`, если их не переопределили? Нет — но README требует замены, а CI проверяет отсутствие `change-me` в прод-окружении.

### Надёжно
- Healthcheck + порядок старта: postgres — `pg_isready`, php — `GET /health`; зависимые сервисы через
  `depends_on: condition: service_healthy`. Данные на named volumes (`pgdata`, `redisdata`, `minio`) — рестарт ничего не стирает.
- Воспроизводимость: точные теги образов (`pgvector/pgvector:pg16`, а не `latest`); `docker compose config` валиден;
  повторный `up -d` идемпотентен. Локальный стенд = CI-стенд (одна команда, различия только env override-файлом).
- Каждый сервис отвечает `GET /health` → `200 {"status":"ok","service":"…"}`; gateway дополнительно проверяет связность downstream в `/health/deep` (не блокирующе, с таймаутом 2с).

### Расширяемо (главное: новый сервис за час, а не за неделю)
- Новый микросервис = копипаст одной compose-«строфы» по шаблону из `infra/SERVICE_TEMPLATE.yml`
  (создай этот файл в 001: образ, env, healthcheck, depends_on, сеть) + строка в Makefile + `.env.example`.
  Если для добавления сервиса надо править 5 мест руками — шаблон плохой, переделай.
- Контракт событий (`message.chunk/completed`, `location.changed`, `chat.summarized`) — замороженный словарь в `infra/EVENTS.md`
  (создай в 004): имя, канал, поля payload, версия. Новое событие = новая строка + мажорная пометка, переименование запрещено без согласования backend+frontend.
- Конфиги, растущие со временем (лимиты, пороги `LOCATION_*`, очереди Horizon), — через env с дефолтами в compose, а не правкой кода.
- Антипример: «быстрый» 6-й сервис, скопированный с дрейфом (другой образ php, другой формат логов) — дрейф чинится сразу, иначе их станет 10 разных.

### Чистый код (да, в инфре тоже)
- Один способ делать одно действие: один compose, один Makefile, один init-скрипт БД. Дублирующийся shell-код выносится в `infra/scripts/*.sh` с `set -euo pipefail`.
- Имена говорящие: `postgres`, `redis`, `gateway`, `auth-service` — а не `db`, `db2`, `cache-new`.
- Каждый неочевидный хак (sysctl, shm_size, platform) — комментарий ПОЧЕМУ рядом, со ссылкой.

## Типовые практики тикетов
1. **Всё в коде, ничего в устной традиции.** Любой шаг настройки = строка в compose/Makefile/README.
   Init-скрипт `infra/postgres/init.sql`: расширения `pgcrypto/pg_trgm/vector` + БД `auth_db/world_db/chat_db/ai_db`.
2. **12-factor для конфигов** (https://12factor.net/ru/): III (конфиг в env), X (паритет dev/prod).
3. **Локальный стенд = CI-стенд** (см. «Надёжно» выше).

## Скиллы
- Перед тикетом подключить через `skill`: **`laravel-specialist`** (каркас Laravel-проектов, `/health`-роуты,
  конфиг Reverb/Horizon) + фоном **`clean-code`** (читаемые конфиги и Makefile).
- Не хватает знаний (например, по Reverb-auth или CI) — `find-skills`, дока https://opencode.ai/docs.
  Подходящего скилла нет — так и написать в итоге тикета, работать по референсам ниже.

## Референсы — что смотреть и зачем
- Как держать конфиги: https://12factor.net/ru/ — 12 факторов, обязательно III (конфиг в env) и X (паритет dev/prod).
- Compose-синтаксис: https://docs.docker.com/compose/ — `depends_on` с `condition`, healthcheck, volumes.
- Reverb (наш WS-сервер): https://laravel.com/docs/11.x/reverb — установка, `REVERB_*` env, каналы.
- Broadcast-авторизация каналов: https://laravel.com/docs/11.x/broadcasting — `routes/channels.php`, приватные каналы.
- Postgres 16: https://www.postgresql.org/docs/16/ — типы, расширения.
- pgvector-образ: https://github.com/pgvector/pgvector — какие теги существуют, как включается расширение.
- Redis: https://redis.io/docs/latest/ — persistence/volume, чтобы очереди не терялись при рестарте.
- S3-совместимое хранилище: https://min.io/docs/minio/linux/index.html — бакеты под обложки/аватары.

## Как проверять работу
```bash
docker compose -f infra/docker-compose.yml up -d
docker compose -f infra/docker-compose.yml ps        # все healthy, а не just "running"
curl localhost:8080/health  # ... по очереди 8081–8085, везде 200 {"status":"ok"}
docker compose -f infra/docker-compose.yml restart postgres  # данные на месте (volume)
```
Чек-лист приёмки:
- [ ] Чистая машина: clone → 2 команды из README → все health 200, ноль ручных шагов.
- [ ] WS: подписка без auth → 403, с токеном участника → коннект (видно в логе Reverb).
- [ ] Повторный `up -d` идемпотентен; рестарт postgres не стирает данные.
- [ ] В репо нет секретов (grep выше пуст), `.env.example` покрывает все ключи из `AI_WORKFLOW.md` §7.
- [ ] Новый сервис по `SERVICE_TEMPLATE.yml` поднимается копипастом одной строфы (проверяется ревью).
- [ ] Definition of Done: `AI_WORKFLOW.md` §5 + `Status: DONE` в тикете + галочка в `_BOARD.md`.
