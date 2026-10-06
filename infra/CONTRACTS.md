# CONTRACTS — зафиксированные контракты API/WS/SSE (v1.2)

Источник правды: `gateway/app/Services/DownstreamRouter.php` + `route:list` сервисов + `infra/EVENTS.md` + `frontend/src/api/*`.
Переименование событий/полей без согласования backend+frontend запрещено.

## 1. Gateway routing (`ANY /api/v1/{any}`)

| Префикс | Сервис | Примечание |
|---|---|---|
| `register, login, me, logout` | auth-service | public: register/login; остальное Bearer |
| `worlds, personas, locations, lore, prompt-templates, s` | world-service | `s/{token}` public |
| `chats, messages, shared, reports, moderations` | chat-service | `shared/chats/{token}` public |
| `ai` | ai-orchestrator | `ai/providers`, `ai/lore-idea`, `ai/world-idea` |
| `admin/usage` | ai-orchestrator | только `X-User-Is-Admin=1` |
| `admin/reports` | chat-service | только админ |
| `media` | auth-service (аватары) + world-service (обложки) | multipart, Bearer |
| `/internal/*` | никогда наружу | 404 через gateway, `X-Internal-Token` внутри сети |

Особые маршруты gateway: `POST /chats/{chat}/messages` (throttle chat-send 30/мин), `GET /chats/{chat}/stream` (SSE, timeout 0), `POST /broadcasting/auth` (pusher-подпись).

## 2. Ключевые REST-контракты

- `POST /register|/login` → `201/200 {data:{user,token}}`; `GET /me` → `{data:{user,entitlements}}`; `PATCH /me {name,avatar_url,age_confirmed}`.
- `GET /me/entitlements` → `{data:{plan,daily_messages,worlds_limit,context_window,...}}`.
- `POST /worlds` → `201 {data:{id,system_prompt}}`; `GET /worlds?genre&tag&search`; `DELETE /worlds/{id}` → `204` или `409 WORLD_HAS_CHATS` (+`?force=1`).
- `POST /worlds/{id}/personas|/locations|/lore`, `POST /prompt-templates/{id}/preview`, `POST /ai/lore-idea|/ai/world-idea {field}`.
- `POST /chats {world_id,persona_id}` → `201 {data:{id,current_location,messages}}`; `PATCH /chats/{id} {title,provider,model,context}`.
- `GET /chats/{id}` → `data.provider` (эффективный), `data.provider_reset` (bool), `data.context_estimate`.
- `POST /chats/{id}/messages {content,client_message_id}` → `202 {data:{id,status:sending}}` (идемпотентен по `client_message_id UNIQUE`).
- `GET /chats/{id}/stream?client_message_id=` → SSE `data: {delta}` … `data: [DONE]`.
- `POST /messages/{id}/regenerate|/edit|/rate`, `POST /chats/{id}/stop`, `GET /chats/{id}/operations[/{op}]`.
- `GET /ai/providers` → только включённые `{slug,name,models,is_default}`, без секретов.
- `POST /media` / `POST /worlds/{id}/cover|/personas/{pid}/avatar|/locations/{lid}/image` → `201/200 {data:{url}}` (S3).

## 3. Realtime (см. `EVENTS.md`)

`private-chat.{id}`, `private-world.{id}`. События: `message.chunk`, `message.completed`, `location.changed`, `chat.summarized`, `message.operation.updated` (v2). Реконнект → ресинк `GET /chats/{id}` + переподписка.

## 4. Гарантии

- Все LLM/локация/саммари/fork/delete — только Horizon jobs (`tries=3`, `backoff 10/30/60`, `failed()` пишет лог + `ai_requests`/`message_operations`).
- Идемпотентность: `client_message_id UNIQUE`, `operation_id UNIQUE`.
- Честные ошибки: `422` валидация, `429 + Retry-After` лимиты, `failed + Повторить` в UI.
- Failed jobs видны: админка Health + `GET /operations` polling + WS `message.operation.updated`.

## 5. Проверка

`bash infra/scripts/smoke.sh` (health, auth, миры, чаты, стрим, провайдеры, media, world-idea, операции, админка) + Postman Runner + `php artisan test` каждого сервиса.
