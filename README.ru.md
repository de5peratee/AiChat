# AiChat

AI-чат с мирами и персонажами, собранный как монорепо Laravel-микросервисов: стриминг ответов, пины и скользящие саммари для памяти, отдельный сервис для маршрутизации LLM-провайдеров, ретраев и circuit breaker.

Пет-проект, активный MVP. Демо запускается без API-ключа. Рабочее название продукта в интерфейсе: **Sopire**.

**Статус:** активная разработка, MVP. **Стек:** Laravel, Reverb, PostgreSQL, Redis, Vue 3, Docker.

## Что это

AiChat - веб-платформа, где пользователь создаёт мир, персонажей и общается с LLM-персонажами внутри сюжета. Сервис хранит историю, локации, лор и память диалога, умеет ветвить и перегенерировать ответы, отдавать их потоком по SSE, а события — через Reverb, и работать с несколькими LLM-провайдерами.

Интересен здесь не экран чата, а архитектура: монорепо из Laravel-микросервисов, отдельный AI-orchestrator, очереди, realtime, модерация, кредиты, тарифы Free/Pro и админка MoonShine.

## Что уже работает

- Миры, персонажи, локации и лор.
- AI-чат с потоковой генерацией ответов.
- Память диалога: пины, саммари, ветвление и перегенерация.
- LLM-оркестратор: OpenAI, OpenAI-compatible (OpenRouter и другие), Ollama, fake. Роутинг моделей, ретраи, таймауты, circuit breaker.
- Realtime через Reverb WebSocket и приватные каналы.
- Очереди Laravel Horizon: ответы AI, детект локаций, саммари, broadcast.
- Модерация: жалобы, NSFW-флаги, скрытие по порогу.
- Лимиты Free/Pro и кредитный ledger.
- Админка MoonShine: пользователи, миры, чаты, AI-запросы, кредиты, жалобы, health, аудит.
- Vue 3 SPA: чат, визард мира, голосовой ввод, конструктор промптов, страница Pro.
- Docker Compose стенд с демо-данными, smoke-тестами и Postman-коллекцией.

## Заметки по AiChat

- Вызовы провайдеров с таймаутами, ретраями и circuit breaker. Ошибка обрабатывается и видна.
- Память — это пины и скользящие саммари. Таблица pgvector — заготовка, retrieval пока не реализован.
- У gateway есть OpenAPI и smoke-скрипт на 65 проверок.
- Спеки и тикеты лежат в репозитории. AI пишет черновики, я проверяю.

## Архитектура

```mermaid
flowchart TB
    Browser[Vue 3 SPA] -->|HTTP :8080| Gateway[Gateway]
    Browser -->|WS :8085| Realtime[Realtime / Reverb]
    Gateway --> Auth[auth-service]
    Gateway --> World[world-service]
    Gateway --> Chat[chat-service]
    Gateway --> AI[ai-orchestrator]
    Chat -->|internal LLM API| AI
    Chat -->|broadcast| Realtime
    Chat --> Redis[(Redis / Horizon)]
    Auth --> AuthDB[(auth_db)]
    World --> WorldDB[(world_db)]
    Chat --> ChatDB[(chat_db)]
    AI --> AIDB[(ai_db)]
    Admin[MoonShine admin] --> AuthDB
    Admin --> ChatDB
    Admin --> AIDB
```

- **gateway** - единая точка входа: Sanctum introspect, rate limit, CORS, OpenAPI.
- **auth-service** - пользователи, токены, тарифы и лимиты.
- **world-service** - миры, персонажи, локации, лор.
- **chat-service** - чаты, сообщения, память, модерация, очереди.
- **ai-orchestrator** - LLM-шлюз: провайдеры, роутинг, ретраи, circuit breaker, `ai_requests`.
- **realtime-service** - Reverb WebSocket.
- **admin-service** - MoonShine-админка.
- **frontend** - Vue 3 + Vite + Tailwind.

## Стек

| Слой | Технологии |
|---|---|
| Backend | PHP 8.2+, Laravel 12, Sanctum, Horizon, Reverb |
| AI | OpenAI API, OpenAI-compatible, Ollama, fake provider |
| Data | PostgreSQL 16 (схема pgvector подготовлена), Redis 7 |
| Frontend | Vue 3, Vite, Tailwind CSS, Pinia, Vue Router, Laravel Echo |
| Admin | MoonShine |
| Infra | Docker Compose, S3Mock, MailHog |
| Quality | PHPUnit, Larastan, Pint, ESLint, Vitest, smoke tests, Postman |

## Быстрый старт

```bash
git clone https://github.com/de5peratee/AiChat.git
cd AiChat
make up-all
make seed
```

- SPA: http://localhost:5173 (`user@demo.local` / `password123`)
- Админка: http://localhost:8086/admin (`admin@demo.local` / `password123`)
- OpenAPI: http://localhost:8080/docs

Требования: Docker и Docker Compose v2. PHP и Composer ставить не нужно, они живут в контейнерах.

По умолчанию `AI_PROVIDER=fake`, поэтому демо работает без API-ключей. Для реальной модели задайте `AI_PROVIDER`, `AI_API_KEY` и `AI_BASE_URL` в `ai-orchestrator/.env`.

## Структура репозитория

```text
gateway/            # API gateway, auth introspect, rate limit, OpenAPI
auth-service/       # users, tokens, plans, limits
world-service/      # worlds, personas, locations, lore
chat-service/       # chats, messages, memory, moderation, queues
ai-orchestrator/    # LLM providers, routing, retries, circuit breaker
realtime-service/   # Reverb WebSocket
admin-service/      # MoonShine admin
frontend/           # Vue 3 + Vite + Tailwind
infra/              # Docker Compose, scripts, events
tickets/            # specs and implementation notes
```

## Проверки

```bash
bash infra/scripts/smoke.sh   # сквозной smoke: 65 проверок через gateway
make test                     # тесты auth-service
```

Postman: импортируйте `postman_collection.json`, выставьте `gateway_url=http://localhost:8080`.

## Документация

- [USER_GUIDE.md](USER_GUIDE.md) - пользовательский сценарий.
- [admin-service/ADMIN.md](admin-service/ADMIN.md) - админка.
- [infra/EVENTS.md](infra/EVENTS.md) - WebSocket-события.
- [tickets/](tickets/) - спеки и решения по спринтам.
- `http://localhost:8080/docs` - OpenAPI.

## Ограничения

- Пет-проект, MVP.
- Админка читает `auth_db`, `chat_db` и `ai_db` напрямую. Это MVP-упрощение.
- Интерфейс на русском.
- Часть сценариев ещё в разработке.

## Планы

- Вынести админские чтения в отдельный API.
- Добавить больше тестов и наблюдаемости.
- Улучшить память и RAG-контекст.
- Подготовить production-деплой.
