# TICKET-002 — Gateway: каркас + auth-proxy + throttle + OpenAPI

```meta
Status: DONE (2026-10-05, тесты: 12 passed)
Sprint: 0
Depends: TICKET-001, TICKET-003 (можно мокать auth через Fake)
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Единая точка входа `/api/v1` — auth-проверка, лимиты, проксирование, CORS, доки.

## Бизнес-контекст
Фронт ходит только в gateway (`:8080`). Все внутренние сервисы за `INTERNAL_SECRET`, напрямую из браузера недоступны.

## Объём
- Laravel-проект `gateway/`, `DB_DATABASE=auth_db` не нужна (stateless, можно pgsql-подключение-заглушка или вовсе без БД — только кэш Redis).
- Middleware-цепочка: `request_id` (header `X-Request-Id`, генерация + лог) → `auth.introspect` (`GET auth-service/internal/me` с Bearer, кэш 60с в Redis `auth:token:<sha256>`, проброс `X-User-Id`, `X-User-Is-Admin`) → `throttle:api,60,1` + отдельный `throttle:chat-send,30,1` на `POST */messages` → proxy.
- Прокси-таблица маршрутов: `/api/v1/auth/* → auth-service`, `/worlds|/personas|/locations|/prompt-templates → world-service`, `/chats|/messages → chat-service`, `/ai/* → ai-orchestrator`. Таймаут 5с, ретрай 1 раз на GET.
- CORS: `localhost:5173` + env `FRONTEND_URL`. Scramble/dedoc OpenAPI на `/docs`.
- `POST /internal/broadcast-auth` — проверка доступа к `private-chat.{id}` для Reverb (дергает chat-service).

## API (входящие примеры)
```http
GET /api/v1/worlds  →  Authorization: Bearer 1|...  → прокси + X-User-Id: 1
→ 401 без токена · 429 при превышении лимита
```

## Acceptance Criteria
- [ ] Без токена → 401 JSON `{"message":"Unauthenticated"}`.
- [ ] С валидным токеном `X-User-Id` доходит до downstream (проверить логом/заглушкой).
- [ ] Превышение лимита → 429 с `Retry-After`.
- [ ] `/docs` открывается, `X-Request-Id` возвращается в ответе.

## Проверки
`php artisan route:list --path=api` · Pest: `guest 401`, `throttle 429`, `proxy forwards X-User-Id`.

## Итог выполнения
- Дата: 2026-10-05. Gateway stateless (8080): request_id → auth.introspect → throttle → proxy.
- Что сделано:
  - `AuthIntrospect`: Bearer → `GET auth/internal/me`, кэш Redis/array 60с (`auth:token:<sha256>`), проброс `X-User-Id/X-User-Is-Admin/X-Internal-Token/X-Request-Id`; без токена → 401.
  - `DownstreamRouter`: таблица `/v1/*` → auth/world/chat/ai; `/internal/*` никогда не проксируется (404); таймаут 5с, ретрай 1× только GET, downstream-ошибка → 502.
  - Лимиты: `throttle:api` 60/мин + `throttle:chat-send` 30/мин на `POST /chats/{id}/messages`, честный 429 с `Retry-After`.
  - CORS (`localhost:5173` + `FRONTEND_URL`), Scramble UI на `/docs`, `GET /health/deep` (связность, таймаут 2с), `POST /broadcasting/auth` (stub до 018).
- Проверки: 12 тестов passed (guest/invalid 401, register 201 без introspect, X-User-Id downstream, 429+Retry-After, request-id, internal 404); `pint --test` чист; `route:list` ок.
