# TICKET-004 — Realtime-каркас (Reverb) + контракт событий

```meta
Status: DONE (2026-10-05, тесты: 13 passed, WS end-to-end → TICKET-018)
Sprint: 0
Depends: TICKET-001, TICKET-003
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
WebSocket-каналы и авторизация; события-заглушки под будущие jobs.

## Бизнес-контекст
Живая смена локации и стриминг без перезагрузки — фундамент immersion. Каркас делаем рано, начинку (018) — позже.

## Объём
- `realtime-service` на Laravel Reverb (`REVERB_HOST/PORT/APP_ID/KEY/SECRET`), Redis-драйвер broadcast.
- `routes/channels.php`:
  - `private-chat.{chatId}`: разрешить если requester = `chat.user_id` ИЛИ owner мира (проверка через chat-service `GET /internal/chats/{id}/members`, кэш 30с).
  - `private-world.{worldId}`: owner или мир public.
- События-заглушки (DTO-формат финального контракта!): `MessageChunk{client_message_id, delta}`, `MessageCompleted{message}`, `LocationChanged{chat_id, from, to, location, reason}`, `ChatSummarized{chat_id, summary}`.
- Фронт-заготовка `frontend/src/composables/useEcho.ts` (laravel-echo + pusher-js, authEndpoint gateway `/broadcasting/auth`).
- Тест: `Broadcast::fake()` + assert подписки ok/forbidden.

## Acceptance Criteria
- [ ] Подписка без auth → 403; с auth участника → коннект.
- [ ] Формат событий совпадает с §3.7 мастер-промта (имена и поля — 1-в-1).
- [ ] Реконнект-гайд в README (фронт делает ресинк `GET /chats/{id}`).

## Проверки
Reverb-лог коннекта · Pest broadcast-тесты.

## Итог выполнения
- Дата: 2026-10-05. Realtime-каркас (8085, Reverb): каналы + события-заглушки в финальном формате.
- Что сделано:
  - `routes/channels.php`: `private-chat.{id}` (участник или owner мира), `private-world.{id}` (public или owner); резолв юзера из Bearer через `ChannelAuthorizer` (introspect 60с + membership 30с, fail-closed).
  - События `MessageChunk/MessageCompleted/LocationChanged/ChatSummarized` (`ShouldBroadcast`, имена `message.chunk/completed`, `location.changed`, `chat.summarized` 1-в-1 с §3.7).
  - `infra/EVENTS.md` (замороженный контракт v1), `frontend/src/composables/useEcho.ts`, reconnect-гайд в корневом README.
- Проверки: 13 тестов passed (формат событий, member/stranger/downstream-500, public/private-world); `pint` чист.
- Follow-ups (→ TICKET-018/010/005): chat-service `GET /internal/chats/{id}/members` и world-service `GET /internal/worlds/{id}` пока отсутствуют (заглушки deny) — тогда же WS end-to-end тест коннекта.
