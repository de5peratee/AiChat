# Sopire — запуск стенда за 5 минут (TICKET-001)

Монорепо микросервисов Laravel: gateway (8080), auth (8081), world (8082),
chat (8083), ai-orchestrator (8084), realtime/Reverb (8085), админка (8086, MoonShine), фронт (5173).
Дизайн-система (бело-glass, SVG-иконки, скелетоны/анимации): `tickets/frontend/DESIGN.md`; руководство пользователя: `USER_GUIDE.md`.

## Требования

Docker + Docker Compose v2. Больше ничего ставить не нужно (PHP/Composer живут в контейнерах).

## Запуск

```bash
make up          # postgres+redis+mailhog+все php-сервисы Sprint 0
make health      # проверить /health на 8080/8081/8095
```

Полный стенд с очередями и фронтендом:

```bash
make up-all      # профили sprint2 (Horizon) + frontend (Vite :5173) + админка :8086
make seed        # демо-данные (идемпотентно)
open http://localhost:5173   # демо: user@demo.local / password123
open http://localhost:8086/admin  # админка MoonShine: admin@demo.local / password123
```

Первый старт долгий (сборка PHP-образа ~3–5 мин). Повторный `make up` идемпотентен.

Проверка по контракту TICKET-001:

```bash
curl localhost:8080/health  # {"status":"ok","service":"gateway"}
curl localhost:8081/health  # {"status":"ok","service":"auth-service"}
curl localhost:8082/health  # world-service (заглушка до Sprint 1)
curl localhost:8083/health  # chat-service (заглушка до Sprint 2)
curl localhost:8084/health  # ai-orchestrator (заглушка до Sprint 2)
curl localhost:8095/health  # realtime-service (WS — 8085)
curl localhost:8086/health  # admin-service (MoonShine :8086/admin)
curl localhost:8080/health/deep  # связность gateway→сервисы (неблокирующе, 2с)
open http://localhost:8080/docs   # OpenAPI gateway
open http://localhost:5173        # SPA (профиль frontend)
```

## Архитектура (монорепо)

```
                       browser ── HTTP :8080 ── gateway (Sanctum introspect, rate-limit, CORS)
                       browser ── WS   :8085 ── realtime-service (Reverb)
                                                   ▲
 infra/docker-compose.yml                          │ broadcast (Horizon queue `broadcasts`)
 ┌──────────────┬──────────────┬──────────────┬───┴──────────┬─────────────┐
 │ auth :8081   │ world :8082  │ chat :8083   │ ai :8084     │ realtime    │
 │ auth_db      │ world_db     │ chat_db      │ ai_db        │ (channels)  │
 │ users        │ worlds       │ chats        │ ai_requests  │             │
 │ personas юзера│ personas     │ messages     │ credits      │             │
 │ activity_log │ locations    │ location_evt │ (LLM-шлюз)   │             │
 │              │ lore, shares │ pins, reports│              │             │
 └──────┬───────┴──────┬───────┴──────┬───────┴──────┬───────┴─────────────┘
        └── Redis (кэш, очереди, SSE-handoff) ── Horizon (chat-service) ── Postgres 16 + pgvector
```

- **chat-service** владеет чатами и очередями (`ai-replies`, `location-detect`, `summaries`, `broadcasts`), **ai-orchestrator** — LLM-шлюз (провайдеры, ретраи, `ai_requests`).
- Публичные маршруты: `POST /register|/login`, `GET /s/{token}`, `GET /shared/chats/{token}`, WS-подписки через `POST /broadcasting/auth`; остальное — Bearer Sanctum (gateway introspect).

## Переменные окружения (основные)

| Ключ | Где | Назначение |
|---|---|---|
| `INTERNAL_SECRET` | все сервисы | X-Internal-Token между сервисами |
| `AI_PROVIDER`, `AI_API_KEY`, `AI_BASE_URL` | ai-orchestrator | провайдер (fake/openai/ollama/anthropic) |
| `AI_MODEL_DEFAULT`, `AI_MODEL_CHEAP`, `AI_FALLBACK_MODEL` | ai/chat | модели ответов/служебных вызовов |
| `LOCATION_CHECK_EVERY`, `LOCATION_CONFIDENCE_MIN` | chat | частота и порог детекта локации |
| `SUMMARY_EVERY`, `FREE_DAILY_MESSAGES` | chat | память и дневной лимит Free (обе стороны) |
| `MODERATION_LLM`, `REPORTS_HIDE_THRESHOLD` | chat | LLM-проверка и порог скрытия по жалобам |
| `REVERB_*` | chat/realtime/gateway | WS-каналы и подпись |
| `DB_*`, `REDIS_*`, `S3_*` | все | инфраструктура (секреты — только `.env`) |

## Демо за 5 минут

```bash
make up-all
make seed          # идемпотентно: demo-юзеры, 6 миров, демо-чат «Таверна у эфира», балансы
open http://localhost:5173   # user@demo.local / password123
```

Демо-чат содержит 12 сообщений, смену локации Таверна→Тёмный лес (таймлайн в правой панели), вариант ответа для свайпов, лайк и два пина памяти.

Сквозной smoke всего MVP (7 сервисов + 42 проверки через gateway):

```bash
bash infra/scripts/smoke.sh   # PASS=42 FAIL=0 на чистом стенде
```

Postman: импортируйте `postman_collection.json`, env `gateway_url=http://localhost:8080`, запустите Runner — 52 запроса с проверками.

## Админка (MoonShine)

- URL: http://localhost:8086/admin (`admin@demo.local` / `password123`), русская локаль, фирменный логотип Sopire,
  **стандартный дизайн и стиль MoonShine**, без упоминаний CutCode/документации в интерфейсе.
- Документация админки (источник правды): [`admin-service/ADMIN.md`](admin-service/ADMIN.md) — аудит, IA,
  разделы, поля, действия, графики, права, health, аудит-журнал, расширение.
- **Навигация по смыслу**: Модерация / Контент / Платформа / Система + блок «Быстрые действия» в сайдбаре.
- **Состояние системы**: HTTP-сервисы, 5 БД, Redis, очередь/Horizon, failed jobs, диск, кеш (Healthy/Warning/Critical).
- **Журнал действий** (admin_activity): кто/что/когда/объект/IP, фильтры и поиск; аудит пишется автоматически.
- **Роли**: супер-админ (Admin) — полный доступ; модератор (Moderator) — просмотр + модерация жалоб,
  без управления данными (политики Gate + проверки в контроллерах).
- Дашборд «Обзор»: 6 метрик + графики **ApexCharts** (плагин `moonshine/apexcharts`): AI-запросы и токены за 14 дней,
  регистрации, жалобы по статусам, тарифы; быстрые действия во все разделы.
- Меню с группами: **Модерация** (Жалобы с «Принять»/«Отклонить»/«Вернуть», flagged-Модерация),
  **Контент** (Чаты, Миры), **Платформа** (Пользователи, AI-запросы, Кредиты).
- **Максимум информации**: у пользователя — баланс, чаты, персоны, последние движения кредитов и чаты;
  у мира — счётчики персон/локаций/лора/чатов и список чатов; у чата — число сообщений и последнее сообщение.
- **Управление сущностями**: формы пользователя (тариф/18+/админ/аватар), мира (жанр/тон/доступ/18+/избранное/описание/обложка)
  и чата (название/пин/архив); переключатели в строках; soft-delete чата; повторное открытие жалобы;
  ручное начисление кредитов (баланс + журнал, транзакция).
- Всё связано: жалоба показывает объект (мир/чат/сообщение) и автора, модерация — чат и сниппет сообщения,
  AI-запросы и кредиты — чат/пользователя (перекрёстные ссылки между карточками).
- Профиль администратора: имя, e-mail, аватар-ссылка, смена пароля (hash-cast `AdminUser`).
- Админка читает `chat_db/ai_db/auth_db` напрямую (MVP-упрощение), доменные действия — через internal API.

Демо-юзеры (после `make seed`): `admin@demo.local` / `user@demo.local`, пароль `password123`.

## Полезное

```bash
make down        # остановить (данные в volumes pgdata/redisdata)
make logs        # логи всех сервисов
make ps          # статусы
make test        # тесты auth-service
make migrate     # миграции всех сервисов
make seed        # демо-сиды auth
make shell-auth  # шелл в auth-service
docker compose -f infra/docker-compose.yml up -d s3  # S3Mock (S3 API, бакет covers сам)
```

## Конфигурация

Секреты только из env. Скопируй `.env.example` → `.env` в папке сервиса
(`make up` делает это сам), замени `change-me-*`. В репо коммитятся только
`.env.example`. Проверка перед Done:

```bash
grep -riE "sk-[a-z0-9]{10,}|AKIA[0-9A-Z]{16}|BEGIN .*PRIVATE KEY" infra/ --include="*.yml" --include="*.env*" --include="*.md"
```

## Reconnect-гайд для фронта (TICKET-004)

WebSocket (Reverb) рвётся — это нормально. После переподключения фронт обязан
сделать ресинк: `GET /api/v1/chats/{id}` и переподписаться на `private-chat.{id}`.
Заготовка клиента: `frontend/src/composables/useEcho.ts`. Контракт событий заморожен:
`infra/EVENTS.md` (переименование без согласования backend+frontend запрещено).

## Новый сервис за час

Шаблон строфы compose: `infra/SERVICE_TEMPLATE.yml`. Плюс строка в Makefile
(`shell-<service>`) и `.env.example` в папке сервиса.

## Sprint 5–8: провайдеры, надёжность, тарифы, гибкость

- **Реестр AI-провайдеров** в бекофисе (раздел «AI-провайдеры»): токены шифруются в ai-orchestrator, включение/выключение,
  дефолт, ping; драйверы openai / openai_compatible (OpenRouter, OpenCode Zen) / ollama / fake; неизвестные драйверы запрещены.
- **Выбор провайдера** на чат (`GET /api/v1/ai/providers`, PATCH чата); выключенный провайдер автоматически сбрасывается на дефолтный.
- **Асинхронные гарантированные операции** regenerate/fork/delete: таблица `message_operations`, ретраи, событие
  `message.operation.updated` (EVENTS v2), статусы и «Повторить» в UI.
- **Гибкий контекст**: окно последних N, слои (лор/пины/саммари), жёсткий бюджет токенов — весь диалог нейросети не уходит.
- **Free/Pro**: единая матрица прав (auth), лимиты миров/пинов/провайдеров/кастомных промптов; отдельная
  промо-страница **Sopire Pro** (`/pro`) с анимацией и подсветкой; Free — 10 сообщений в день.
- **Фронт**: голосовой ввод, конструктор промптов, правка чата/мира из сайдбара, удаление мира прямо из сетки
  (с предупреждением о числе чатов), надёжные списки с retry, липкие настройки с навигацией по разделам,
  гарантированная подсветка в туториале.

## Стабильность запросов (v1.1)

- Gateway-лимит для авторизованных — **300/мин** (анонимный IP — 60/мин); порядок middleware исправлен
  (introspect → throttle), поэтому лимитер считает по пользователю, а не по общему IP.
- Фоновый сбой загрузки чатов/миров не сбрасывает уже показанный список — ошибка видна только когда показывать нечего.
- Тесты герметичны: phpunit.xml форсирует тестовые env, `TestCase` синхронизирует `$_ENV`→`$_SERVER`
  (иначе Docker env «протекал» в тесты и они шли против боевых БД).

## Новая архитектурная деталь Sprint 2

Очереди и Horizon живут в **chat-service** (владелец `chat_db`), ai-orchestrator — LLM-шлюз
(`/internal/llm/*`, провайдеры/reтраи/`ai_requests`). Поднять воркер: `docker compose -f infra/docker-compose.yml --profile sprint2 up -d horizon`.
Провайдер по умолчанию — `AI_PROVIDER=fake` (детерминированные ответы без ключей).

## Известные отклонения Sprint 0-2

- **Белый экран фронта после правки `tailwind.config.js`**: Vite читает конфиг Tailwind только
  при старте; если контейнер был поднят до изменений — CSS-плагин падает на несуществующих
  классах. Лечится `make fe-restart` (в логах `ai-chat-frontend` при этом `shadow-glass` does not exist).

- Laravel 12 вместо 11 из спеки: ветка 11.x EOL, Composer блокирует её установку
  security-advisories (PKSA-*). API/очереди/Reverb-совместимы, PHP 8.3 соблюдён.
- S3-хранилище — Adobe S3Mock (образ `adobe/s3mock`, тянется с Docker Hub; MinIO registry
  не отдаёт образы): бакет `covers`, path-style, данные на volume `s3data`. Без S3 (или при
  `FILESYSTEM_DISK=local`) загрузки идут на локальный `public`-диск — контракт `POST /media`
  и URL не меняются.
- Job'ы генерации — в chat-service (см. выше), а не в ai-orchestrator: сохраняет
  изоляцию БД и не требует кросс-сервисного шаринга классов job'ов.
- WS end-to-end (коннект с токеном участника) — в TICKET-018: каналы/события готовы,
  chat-service broadcast пока пишет в лог (`BROADCAST_CONNECTION`).
- Фронтенд (Sprint 3): shadcn-vue не подключён (интерактивный CLI недоступен в среде сборки) —
  примитивы сделаны на Tailwind-токенах; `system_prompt` live-превью в визарде собирается
  на клиенте (008-preview требует существующий мир/персону); `context_estimate` usage-бара
  считается на клиенте. Lighthouse/валидный HTML и живой браузерный прогон — ручной шаг
  (`npm run typecheck && npm run lint && npm run build`, затем `make up-all`).
