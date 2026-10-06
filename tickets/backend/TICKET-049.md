# TICKET-049 — Гарантированность отработки jobs/очередей

```meta
Status: TODO
Sprint: 10
Depends: TICKET-048
Skills: laravel-specialist
Estimate: M
```

## Цель
Гарантировать: ни одно сообщение/реген/fork/delete/саммари/детект локации не теряется молча. Ретраи, идемпотентность, failed-видимость, честные статусы в UI.

## Контекст
- Владелец очередей — chat-service (Horizon: ai-replies, location-detect, summaries, broadcasts, default). ai-orchestrator — LLM-шлюз с ретраями 3 + backoff + circuit-breaker.
- Уже есть: `client_message_id UNIQUE`, `message_operations operation_id`, `tries=3 backoff`, `BROADCAST_CONNECTION`.
- Аналоги: Chai — честный 429 с Retry-After; SpicyChat обрывает ответы (антипример — не копируем).

## Объём
1. Аудит `GenerateAiReply/DetectLocation/SummarizeChat/Fork/DeleteMessageOperation`: tries/backoff/failed()/lock/stop-флаг/идемпотентность.
2. `ai_requests` пишет `error/fallback` всегда; `message_operations` — queued/running/done/failed + error.
3. Failed jobs видны в админке Health + `GET /chats/{chat}/operations` для polling.
4. Тесты: повторный POST тот же `client_message_id` → 1 запись; kill LLM → status failed + retry ok; stop → partial.
5. Дока: `USER_GUIDE.md` раздел «Что будет если…» (таймаут/429/stop/offline).

## Acceptance Criteria
- [ ] Ни одна долгая операция не выполняется синхронно в контроллере.
- [ ] Все jobs имеют `tries/backoff/failed`, тесты зелёные.
- [ ] UI показывает failed + «Повторить» (связка с TICKET-029).

## API (контракт)
Без ломки; `operations` уже в EVENTS v2.
