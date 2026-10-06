# AI_PROJECT_GUIDE — карта проекта Sopire (AI-Chat RPG)

> Инструкция для AI-агентов: минимально исследовать — максимально быстро найти нужный код.
> Детали процесса: `AI_WORKFLOW.md`. Статусы задач: `tickets/_BOARD.md`. Долг: `tickets/TECH_DEBT.md`.

## 1. Project Overview
Монорепо микро-сервисов **Laravel 12 / PHP 8.3** + SPA **Vue 3 / TS / Vite**. Продукт — ролевой чат с ИИ:
пользователь создаёт/форкает «миры» (шаблоны с персонами, локациями, лором), ведёт чат, ИИ-ответы стримятся,
локация меняется вживую, есть память (саммари/пины), модерация, кредиты, Free/Pro, админка MoonShine.
Общение сервисов — HTTP (`X-Internal-Token`) + Redis-очереди (Horizon) + Reverb (WS) + SSE.

## 2. Repository Map
```
/apps (каждая папка = отдельный Laravel-сервис, свой composer.json, .env, phpunit.xml)
  gateway/          HTTP-фасад: introspect Sanctum, throttle, CORS, proxy, OpenAPI, /health/deep
  auth-service/     регистрация/логин, users, персоны, entitlements (Free/Pro), media, публичный профиль
  world-service/    миры, персоны, локации, лор, промпт-шаблоны, шаринг/форк, медиа миров
  chat-service/     чаты, сообщения, стриминг, память, модерация, кредиты-клиент, очереди+Horizon, broadcast
  ai-orchestrator/  LLM-шлюз: провайдеры (реестр), стрим/once/classify/summarize/rename, ai_requests, кредиты
  realtime-service/ Reverb WS-сервер + broadcasting auth
  admin-service/    MoonShine-админка (модерация/контент/платформа/система) — читает чужие БД + internal API
/frontend/          Vue 3 SPA (Vite :5173)
/infra/             docker-compose.yml, php/Dockerfile, postgres/init.sql, CONTRACTS.md, EVENTS.md, scripts/smoke.sh
/tickets/           система тикетов по ролям (devops/backend/ai-engineer/frontend/release-qa) + _BOARD.md
/.github/workflows/ CI (lint, larastan, tests, audit)
```

## 3. Service Map
```
gateway            entry: public/index.php  port 8080 (host)  DB: none  deps: auth/world/chat/ai (HTTP)
auth-service       port 8081 (127.0.0.1)  DB: auth_db   ext: S3 (аватары)
world-service      port 8082 (127.0.0.1)  DB: world_db  ext: auth (OwnerDirectory), chat (delete chats), S3
chat-service       port 8083 (127.0.0.1)  DB: chat_db   ext: world/auth/ai (HTTP), Redis (queue/cache/stream), Reverb
ai-orchestrator    port 8084 (127.0.0.1)  DB: ai_db     ext: LLM providers (OpenAI-compatible/Ollama/Fake)
realtime-service   ports 8085 (WS, 0.0.0.0), 8095 (health, 127.0.0.1)  DB: none  ext: auth/chat/world (channel auth)
admin-service      port 8086 (127.0.0.1)  DB: admin_db + читает auth_db/chat_db/ai_db/world_db
frontend           port 5173  ext: gateway (HTTP), realtime (WS)
```
Внутренние сервисы привязаны к `127.0.0.1` (наружу — gateway/фронт/Reverb). `INTERNAL_SECRET` — общий секрет
межсервисных вызовов; gateway прокидывает `X-User-Id/X-User-Is-Admin/X-User-Plan`.

## 4. Architecture
- **Layers (backend):** Controller → FormRequest → Service → Model → API Resource. Бизнес-логики в контроллерах нет.
- **Направление зависимостей:** infra → app; сервисы друг о друге знают только по HTTP-контрактам (`infra/CONTRACTS.md`)
  и событиям (`infra/EVENTS.md`), не по коду/БД.
- **Межсервисные связи:** cross-service FK нет; связь по `*_id` + проверка в Service/Policy (сервисы деплоятся независимо).
- **Очереди:** только chat-service (владелец chat_db) — Horizon. ai-orchestrator — синхронный LLM-шлюз.
- **События:** 5 broadcast-событий в chat-service (единый источник), realtime-service их только ретранслирует.

## 5. Important Files
```
infra/docker-compose.yml            стенд целиком (порты, профили sprint2/frontend)
infra/CONTRACTS.md                  API/WS/SSE-контракты между сервисами
infra/EVENTS.md                     имена WS-событий (переименование только с согласованием)
infra/scripts/smoke.sh              сквозной smoke через gateway
gateway/app/Services/DownstreamRouter.php   карта proxy resource → сервис
chat-service/app/Jobs/GenerateAiReply.php   ядро генерации ответа (стрим, варианты, операции)
chat-service/app/Services/ChatContextBuilder.php  сборка контекста и бюджет токенов
chat-service/app/Services/ModerationService.php   keyword+LLM модерация
ai-orchestrator/app/Llm/ProviderRegistry.php + LlmProviderFactory.php  реестр/драйверы провайдеров
auth-service/app/Services/Entitlements.php  матрица Free/Pro
frontend/src/stores/chat.ts         крупнейший стор (поток/очередь/операции/варианты)
frontend/src/api/client.ts          единственный axios-клиент, токен, 401, retry GET
```

## 6. Data Flow
HTTP: `Browser → gateway (introspect+throttle) → service → (Service → Model → DB) → Resource → Browser`.
Генерация: `POST /chats/{id}/messages → MessageService (модерация+кредиты) → GenerateAiReply (queue ai-replies)
→ LlmClient → ai-orchestrator /internal/llm/stream → SSE в браузер + broadcast MessageChunk/MessageCompleted`.
Локация: `GenerateAiReply → DetectLocation (queue location-detect) → ai classify → LocationChanged broadcast`.
WS: `Browser ↔ realtime (Reverb) ↔ chat-service broadcast (queue broadcasts)`.

## 7. Commands
```bash
make up / up-all / down / logs / ps / health
make test            # тесты auth-service (в контейнере)
make migrate / seed
docker compose -f infra/docker-compose.yml exec <svc> php artisan test
docker compose -f infra/docker-compose.yml exec <svc> composer analyse   # larastan level 5
docker compose -f infra/docker-compose.yml exec <svc> ./vendor/bin/pint --test
cd frontend && npm run typecheck && npm run lint && npm test
bash infra/scripts/smoke.sh
```
Сервисы: `gateway auth-service world-service chat-service ai-orchestrator realtime-service admin-service`.

## 8. Testing
- Backend: PHPUnit/Pest-like feature+unit, `RefreshDatabase` на Postgres (`*_db_test`), factories, `Http::fake`,
  `Queue::fake`, `Broadcast::fake`, `LlmProviderFake`. Базовые классы `tests/TestCase.php` синхронизируют `$_ENV`→`$_SERVER`.
- Frontend: Vitest + happy-dom (`src/**/*.spec.ts`).
- Запуск: см. §7. Все тесты: backend 353, frontend 42.

## 9. Database
Postgres 16 (образ `pgvector/pgvector:pg16`), своя БД на сервис: `auth_db`, `world_db`, `chat_db`, `ai_db`, `admin_db`.
- Enum-поля — `VARCHAR + CHECK + Rule::in` (не native PG enum).
- Время — `TIMESTAMPTZ`; идемпотентность — `UNIQUE(client_message_id)`.
- Ключевые таблицы: `users`, `user_personas`; `worlds`, `personas`, `locations`, `world_lore_entries`,
  `world_shares`, `prompt_templates`; `chats`, `messages`, `chat_shares`, `location_events`, `chat_memory_pins`,
  `memory_embeddings`, `moderations`, `reports`, `message_operations`; `ai_requests`, `credit_balances`,
  `credits_ledger`, `llm_providers`; `moonshine_users`, `admin_activity`.
- Ограничения: partial-unique один default-провайдер и одна default-персона; `worlds.chats_count >= 0`.
- Миграции: `php artisan migrate` в каждом сервисе; кросс-сервисных FK нет.

## 10. External Integrations
- **LLM-провайдеры** (ai-orchestrator): драйверы `openai`, `openai_compatible` (OpenRouter/OpenCode Zen),
  `ollama`, `fake`; токены шифруются (`APP_KEY`), реестр в БД; retry+backoff+circuit в `LlmService`; таймаут из реестра.
  `base_url` валидируется (http/https, запрет private/loopback).
- **S3** (S3Mock `adobe/s3mock`): аватары/обложки; `AWS_USE_PATH_STYLE_ENDPOINT=true`.
- **Reverb** (WS): подпись `REVERB_*`; realtime-service авторизует приватные каналы через internal API.
- Секреты только из `.env`; в тестах — фейки.

## 11. Queues (chat-service, Horizon)
```
ai-replies        producer: MessageService/GenerateAiReply   payload: chatId,userMessageId,regenerateOfId?,operationId?
                  retry: tries=3 backoff=[10,30,60] timeout=300   fail: failed() + operation failed
location-detect   producer: GenerateAiReply follow-up         tries=3 backoff=[10,30,60] timeout=120
summaries         producer: GenerateAiReply follow-up         tries=3 backoff=[30,60,120] timeout=120
broadcasts        producer: broadcast() событий               retry: Horizon default
default           producer: Delete/ForkMessageOperation       tries=3 backoff=[10,30,60]
```
Horizon `horizon:snapshot` в расписании (метрики). Воркер: `docker compose --profile sprint2 up horizon`.

## 12. Caching
- Redis (prod) / array (tests): `auth:token:<sha256>` introspect (успех 30с, негатив 3с), `worlds:public:*` (60с),
  `persona:feedback:{id}`, `loccheck:{chatId}`, `stop:{chatId}` (60с), `gen:{chatId}` lock (180с),
  `usage:{from}:{to}` (300с), SSE-канал в Redis-списке (`STREAM_DRIVER`).

## 13. Common Pitfalls
```
DO NOT:
- вызывать LLM синхронно из контроллера (только через job/queue);
- доверять клиентским X-User-* напрямую — источник правды gateway (в сервисах — ServiceIdentity);
- писать бизнес-логику в контроллер или abort() из сервиса;
- добавлять cross-service FK или читать чужую БД из бизнес-логики (кроме admin-service как проекции);
- хранить секреты/токены в логах, коде, тестах (в тестах — фейки);
- менять имена WS-событий без обновления infra/EVENTS.md + фронта;
- создавать два is_default (provider/persona) — БД отвергнет (partial unique);
- использовать Redis KEYS в горячем пути (только SCAN/точечные ключи).
IMPORTANT:
- strict_types=1 везде; `composer analyse` (larastan) должен быть зелёным — не прятать ошибки новым baseline;
- новый эндпоинт: FormRequest → Service → Resource + Policy + тест; список из N = константа запросов;
- money/credits — транзакция + lockForUpdate; идемпотентность по client_message_id/operation_id/ref_id;
- после правок backend-кода перезапускай долгоживущие процессы: `docker compose restart horizon chat-service ai-orchestrator`
  (воркер/`php artisan serve` держат загруженные классы в памяти — иначе изменения не применятся);
- провайдер LLM — внутренняя деталь: фронт шлёт только модель, бэкенд выводит провайдера (`AiProviderCatalog::providerForModel`).
```

## 14. Architectural Rules
1. Тонкий контроллер; бизнес-логика в Service; ответы через Resource.
2. Зависимости через DI; интерфейсы только в реальных точках изменчивости (напр. `LlmProvider`).
3. Валидация только FormRequest (Rule::in, лимиты); mass-assignment через `$fillable`/allow-list.
4. Авторизация — Policy/Gate; чужой private-ресурс = 404 (без утечки существования).
5. Долгое — в очередь; падения предсказуемы (422/403/404/202/429 с Retry-After).
6. Контракты `/api/v1`; breaking change = новая версия/эндпоинт.

## 15. Known Technical Debt
`tickets/TECH_DEBT.md`: TD-001 (admin enum-мапперы → backed-enum), TD-002 (PHPStan baseline → обнуление),
TD-003 (LLM-стрим retry + атомарная дневная квота), TD-004 (остаточный stock-мусор/зависимости).

## 16. Current Status
- Спринты 0–20 (функциональность MVP) — DONE.
- **Спринт 21** (073–079, критические дефекты) — DONE. **Спринт 22** (082, 083) — DONE; 080/081 — отложены.
- **Спринт 23** (084 Larastan+strict_types) — DONE. **Спринт 25** (088 БД) — DONE.
- **Спринт 27** (091 rate-limit/CORS, 092 надёжность) — DONE. **Спринт 28** (093 CI, 094 observability) — DONE.
- **Спринт 29** (095 cleanup) — частично; остаток TD-004. **Спринт 24** (086/087 тесты) — частично (регрессионные тесты
  добавлены по ходу; отдельные сюиты SSE/realtime — остаются).
- Итог качества: backend 353 теста, frontend 42; `composer analyse` 7/7 зелёный; pint 7/7; CI добавлен.
