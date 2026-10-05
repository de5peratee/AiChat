# TICKET-018 — Realtime-финал: broadcast из jobs

```meta
Status: DONE (2026-10-05, E2E: WS-клиент поймал location.changed после диалога; gateway 19 тестов)
Sprint: 3
Depends: TICKET-004, TICKET-015, TICKET-016
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Связать jobs и сокеты боевым broadcast'ом.

## Объём
- События `ShouldBroadcast`: `MessageChunk (private-chat.{id})`, `MessageCompleted`, `LocationChanged (private-chat.{id} + private-world.{worldId} для наблюдателей)`, `ChatSummarized` — поля 1-в-1 с 004.
- `broadcastOn()` = `PrivateChannel`, `broadcastAs()` = `message.chunk` и т.д. (точки, не Backslash-классы — фронт слушает `.message.chunk`).
- Авторизация каналов через gateway `POST /broadcasting/auth` → проброс в chat/world-service (кэш 30с).
- Horizon: отдельная очередь `broadcasts`, метрики в Telescope; интеграционный тест `GenerateAiReply → Broadcast::fake assert message.chunk* + completed`, `DetectLocation → location.changed`.

## Acceptance Criteria
- [ ] Тестовый WS-клиент (wscat/echo) ловит `location.changed` при диалоге «иду в лес».
- [ ] Формат событий совпадает с `_BOARD`/004 (регрессия запрещена — snapshot-тест payload).

## Итог выполнения
- Дата: 2026-10-05. Боевой broadcast из job'ов в Reverb + авторизация каналов.
- Что сделано: события chat-service (`ShouldBroadcast`, `broadcastAs` с точками, `broadcastQueue=broadcasts`) — `message.chunk/completed`, `chat.summarized`, `LocationChanged` в `private-chat.{id}` И `private-world.{worldId}` (с `world_id` в payload); Horizon supervisor обрабатывает очередь `broadcasts`; `pusher/pusher-php-server` для Reverb-бродкастера; realtime-service запускает `reverb:start` на 8085 (health — 8095); gateway `POST /broadcasting/auth` — реальная pusher-подпись (HMAC key:secret) с проверкой участия через chat/world-service и кэшем 30с (fail-closed); snapshot-тест контракта событий в chat-service + realtime-service.
- E2E (live): node-клиент (pusher-js) подписался на `private-chat.3` через gateway-auth, реальный диалог «…выхожу из таверны и иду в тёмный лес» (5 реплик, Fake-auto классификатор) → Horizon → Reverb → клиент получил `location.changed`; `chats.current_location_id=2`, строка `location_events` trigger=ai confidence=0.92.
- Проверки: gateway 19, chat 66, ai 25 тестов; `pint --test` чист.
