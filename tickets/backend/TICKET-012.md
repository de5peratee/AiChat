# TICKET-012 — SSE-стриминг ответов

```meta
Status: DONE (2026-10-05, тесты: 4 passed (Stream) + gateway SSE-proxy; всего chat 30)
Sprint: 2
Depends: TICKET-011, TICKET-014 (допустим Fake-стрим)
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Живой стриминг токенов как в ChatGPT (первый токен <3с).

## Объём
- `GET /chats/{id}/stream?client_message_id=` → `Content-Type: text/event-stream`, `Cache-Control: no-cache`, `X-Accel-Buffering: no`; события: `data: {"delta":"..."}\n\n`, финал `data: [DONE]`, ошибка `event: error\ndata: {"code":"..."}`; heartbeat `:ping` каждые 15с; обрыв клиента не роняет job (проверка `connection_aborted()`).
- Handoff через Redis: job (015) пишет чанки в `stream:{client_message_id}` (List, TTL 10 мин, `XADD` альтернатива — в MVP List + `BLPOP` с таймаутом), SSE-хендлер читает блокирующим pop'ом.
  Перед каждым flush хендлер проверяет флаг `stop:{chatId}` (ставится через `POST /chats/{id}/stop`, тикет 011):
  флаг есть → закрыть стрим событием `event: stopped`, дальше чанки не читать.
- Фронт-хук заготовка `useChatStream(chatId, clientMessageId, onChunk)` (полная реализация в 020, здесь контракт + тест заголовков).
- Pest: SSE-заголовки, порядок чанков, `[DONE]` в конце (Fake-провайдер шлёт «lorem ipsum…» по словам).

## Acceptance Criteria
- [ ] `curl -N` показывает чанки по мере генерации, не одним куском.
- [ ] После `[DONE]` ключ Redis истекает (TTL), повторный stream → 404/410.
- [ ] Обрыв соединения (закрытый curl) не даёт exception в логе job'а.
- [ ] `stop:{chatId}` во время стрима → клиент получает `event: stopped`, job завершает сообщение как `partial` (интеграция с 015 через Fake).

## Проверки
Ручной `curl -N` + Pest SSE-тест.


## Итог выполнения
- Дата: 2026-10-05. 4 теста StreamTest + SSE-тест gateway (14).
- Что сделано: `StreamController` SSE (headers, heartbeat 5/15с, stopped/error/[DONE], forget ключа); абстракция `StreamChannel` (prod `RedisStreamChannel` RPUSH+BLPOP+TLL 600, tests `ArrayStreamChannel`); gateway `POST+GET /chats/{id}/stream` потоковый прокси без буферизации; `useChatStream` контракт.
- Найден и исправлен баг PhpRedis: `rpush` массивом давал строку «Array» — чанки теперь скаляром.
