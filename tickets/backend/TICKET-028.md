# TICKET-028 — Асинхронные гарантированные операции сообщений (regenerate/fork/delete)

```meta
Status: DONE (2026-10-06, тесты: chat 88 passed, +5 новых)
Sprint: 6
Depends: —
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Regenerate, fork и delete перестают быть «выстрелил и забыл»/синхронными: операция фиксируется в БД,
выполняется в очереди с ретраями, статус наблюдаем, повторный запрос идемпотентен, результат доезжает до клиента.

## Контекст (ресёрч)
- Regenerate — 202 + job, но без idempotency и без события; fork/delete — синхронные, без broadcast (TICKET-013/011).
- `GenerateAiReply` глотает ошибки (`:114-123`), из-за чего очередь не ретраит LLM-сбои.
- `superseded_by` не пишется; broadcast-контракт v1 в `infra/EVENTS.md`; Horizon tries=1 для broadcasts.

## Объём
1. Миграция `message_operations` (chat_db): `id, operation_id uuid unique, chat_id, message_id null, type (regenerate|fork|delete),
   status (queued|running|done|failed), payload jsonb, result jsonb null, error text null, attempts, timestamps`,
   индексы `(chat_id, id desc)`, `(status)`.
2. Сервис `MessageOperationService`: создать/взять по `operation_id` (идемпотентность), перевести в running/done/failed,
   вернуть снапшот для API; лимит одновременных операций на чат (напр. 3).
3. Jobs (queue `ai-replies`/`default`, tries 3, backoff 10/30/60):
   - `ForkMessageOperation` — копирование чата вместо синхронного контроллера (контроллер отдаёт 202 + operation);
   - `DeleteMessageOperation` — supersede + soft-delete + запись `superseded_by`;
   - regenerate остаётся `GenerateAiReply`, но запускается через операцию (без дублей при повторном POST).
   `failed()` пишет статус failed + ошибку + broadcast (операция не теряется).
4. `GenerateAiReply`: не глотать ошибку — помечать сообщение `failed`, писать операцию, бросать исключение для ретрая очереди;
   на исчерпании попыток — терминальный `failed` + событие (без бесконечных полу-ответов).
5. API: `POST /messages/{id}/regenerate|fork`, `DELETE /messages/{id}` → 202 `{operation_id, status}` (идемпотентно по `Idempotency-Key` или телу),
   `GET /chats/{chat}/operations/{operation}` → статус/результат; `GET /chats/{chat}/operations?active=1`.
6. Realtime: событие `message.operation.updated` (EVENTS.md v2: chat-канал, `{operation_id, type, status, message_id?, error?}`),
   broadcast из jobs/сервиса; зеркало в realtime-service; фронт — TICKET-029.
7. Тесты: повторный POST не плодит операции; fork в очереди; delete пишет superseded_by; падение job → failed + retry →
   терминальный failed с событием; операция переживает рестарт воркера (статусы из БД).

## Acceptance Criteria
- [ ] Все три операции возвращают 202 и видимый статус; повторный вызов возвращает ту же операцию.
- [ ] Ошибки не теряются: сообщение/операция получают `failed` и причину, есть retry.
- [ ] `superseded_by` заполняется; активные ветки не дублируются.
- [ ] Событие `message.operation.updated` уходит в канал чата (тест broadcast).
- [ ] `php artisan test` (chat) + `pint --test` зелёные.

## Follow-ups
- TICKET-029: UI операций.

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: таблица `message_operations` (type/status/result/error/attempts, идемпотентный operation_id); модель+сервис (start идемпотентен, running/done/failed, broadcast); jobs `ForkMessageOperation` и `DeleteMessageOperation` (tries/backoff, failed()); regenerate через операцию (GenerateAiReply принимает operationId, partial/failed/done фиксируются); `superseded_by` заполняется при удалении; API 202 `{operation_id,status}` + `GET /chats/{chat}/operations[/{id}]`; событие `message.operation.updated` (EVENTS v2) + зеркало в realtime-service.
- Проверки: chat-service 88 passed (367 assertions), pint ok; `migrate --force` на dev — DONE.
- Follow-ups: TICKET-029 — UI операций (WS + ретраи).
