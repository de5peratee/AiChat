# TICKET-015 — GenerateAiReply job (главный job генерации)

```meta
Status: DONE (2026-10-05, тесты: 10 passed (Builder+Job); всего chat-service 40)
Sprint: 2
Depends: TICKET-010, TICKET-011, TICKET-012, TICKET-014
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Сборка контекста → стрим LLM → сохранение ответа → триггер детекта локации/саммари.

## Объём
- Job `GenerateAiReply(chatId, userMessageId)` (очередь `ai-replies`, `tries=3`, `backoff=[10,30,60]`, `failed()` → `messages.status=failed + broadcast error`).
- `ChatContextBuilder` (порядок важен — front-load, модель внимательнее к началу):
  `identity (definition персоны, {{char}}/{{user}} разресолвлены) + POV-guard («{{char}} никогда не говорит и не действует за {{user}}») + world_lore (сработавшие lore entries из 007, ≤800 токенов) + current location + summary + последние 15 (только АКТИВНЫЕ варианты) + few-shot первыми`;
  обрезка при переполнении дропом старых (summary покрывает); плейсхолдеры `{{user_name}}` (default user_persona из 003),
  `{{current_date}}` (паттерн Open WebUI `{{USER_NAME}}`/`{{CURRENT_DATE}}`, см. RESEARCH.md §1).
- **Post-history нудж** (паттерн ST «Post-History Instructions» — последнее в промте = максимальный вес):
  после истории сообщений добавляется короткий блок:
  `[Текущая локация: {name} — {1 строка описания}. Отвечай в стиле greeting персоны. За {{user}} не говоришь и не действуешь.]`
  Это дублирует location-напоминание в конце контекста (depth-0 логика) — защита от «уплывания» из локации в длинных чатах.
  Unit-тест: собранный промт заканчивается нуджем с актуальной локацией.
- Стрим: `LlmProvider::chatStream` → перед каждым чанком проверка Redis-флага `stop:{chatId}` (011/012):
  флаг есть → завершить сообщение как `partial`, broadcast `message.completed{partial:true}`, очистить флаг.
  Иначе → чанки в Redis `stream:{client_id}` (012) + broadcast `message.chunk` (004/018) → по завершении создать
  `messages(role=assistant, status=done, model_used, tokens_in/out, parent_id/variant_index)` → `chats.last_message_at=now()` → broadcast `message.completed`.
- После: инкремент Redis-счётчика `loccheck:{chatId}`; если `% LOCATION_CHECK_EVERY(5)==0` → `DetectLocation::dispatch` (016); если сообщений после `summary_upto > SUMMARY_EVERY(20)` → `SummarizeChat::dispatch` (017).
- Ошибки: таймаут/429 после ретраев → `status=failed`, broadcast `error`, 1 попытка fallback-моделью.
- Pest с `LlmProviderFake`: создаётся assistant-ответ; чанки в Redis; счётчик триггерит DetectLocation (mock assertDispatched).

## Acceptance Criteria
- [ ] Job с Fake даёт связный ответ и `message.completed` в `Broadcast::fake`.
- [ ] Длинный чат (30 сообщений) обрезается builder'ом, но summary сохраняется в system; в контекст идут только активные варианты.
- [ ] Builder резолвит `{{char}}/{{user}}/{{user_name}}/{{current_date}}` и включает POV-guard + сработавшие lore entries (unit-тест на собранный system).
- [ ] Stop-флаг посреди стрима → `partial` + очистка флага.
- [ ] Провал провайдера → `failed` + retry запланирован (assert `failed()` пишет error).


## Итог выполнения
- Дата: 2026-10-05. 10 тестов (ChatContextBuilder + GenerateAiReply).
- Что сделано: `GenerateAiReply` — Redis-лок цепочки `gen:{chatId}` (сообщение во время стрима ждёт, не параллелит), идемпотентность по parent_id, стрим → чанки в StreamChannel + broadcast `message.chunk`, stop между чанками → `partial` + очистка флага, сохранение assistant (status/model/tokens/variant_index), broadcast `message.completed`, счётчик `loccheck` каждые `LOCATION_CHECK_EVERY` → `DetectLocation`, порог сообщений → `SummarizeChat`; ошибки → `status=failed` + `__ERROR__` в канал. `ChatContextBuilder`: snapshot + POV-guard + lore (007 через internal) + пины + summary + 15 активных сообщений + post-history нудж последним; плейсхолдеры `{{char}}/{{user}}/{{user_name}}/{{current_date}}`; обрезка без потери summary. `AuthClient` + auth-service `GET /internal/users/{id}` (имя + default user_persona).
