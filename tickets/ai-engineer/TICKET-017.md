# TICKET-017 — SummarizeChat + память (+pgvector-заглушка)

```meta
Status: DONE (2026-10-05, тесты: 7 passed (Memory); всего chat-service 53)
Sprint: 2
Depends: TICKET-015
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Длинные ролевки не забывают начало; задел под векторную память v2.

## Объём
- Job `SummarizeChat(chatId)` (очередь `summaries`): если `count(id > summary_upto) >= SUMMARY_EVERY(20)` → `chatOnce` («сожми в хронику 300 слов от 3-го лица + факты о герое + цель», max_tokens 500) → `UPDATE chats(summary, summary_upto_message_id=last_id)` → broadcast `chat.summarized`.
- **Ручной слой памяти** (паттерны: Janitor chat memory box + C.AI memory pins, см. RESEARCH.md §5 — самый дешёвый прирост «ощущения памяти»):
```sql
chat_memory_pins(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
  content VARCHAR(500) NOT NULL, created_by BIGINT NOT NULL, is_ai BOOL DEFAULT false,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_pins_chat ON chat_memory_pins(chat_id);
```
  `GET/PATCH /chats/{id}/summary` (участник чата: прочитать/отредактировать саммари вручную; правка не трогает `summary_upto`),
  `GET/POST/DELETE /chats/{id}/pins` (факты ≤500 символов, лимит 30 на чат; `is_ai=true` — пины, предложенные саммарайзером:
  `SummarizeChat` дописывает до 3 кандидатов-пинов `is_ai=true`, юзер подтверждает/удаляет). Пины всегда в system (до summary).
- `ChatContextBuilder::build()` — единый сборщик (используется 015): `system + summary + recent(15)`; тест на обрезку (40 сообщений → в контекст только summary + 15).
- Миграция-заглушка под v2 (НЕ заполнять в MVP):
```sql
memory_embeddings(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
  chunk TEXT NOT NULL, embedding vector(1536) NULL, created_at TIMESTAMPTZ DEFAULT now());
```
- Pest: чат 25 сообщений → после job `summary` непустое + `summary_upto` = last; builder не превышает лимит.

## Acceptance Criteria
- [ ] Саммари пишется и используется в следующем `GenerateAiReply` (интеграционный тест 015+017).
- [ ] Миграция `vector(1536)` применяется на pgvector-образе (проверка в 001/024).
- [ ] Ручное summary сохраняется и попадает в контекст; пины (31-й → 422); AI-пины создаются job'ом с `is_ai=true`.


## Итог выполнения
- Дата: 2026-10-05. 7 тестов MemoryTest; всего chat-service 62.
- Что сделано: `SummarizeChat` (порог SUMMARY_EVERY, хроника от 3-го лица, `summary_upto_message_id`, broadcast `chat.summarized`, до 3 AI-пинов `is_ai=true` без дублей); `chat_memory_pins` CRUD (лимит 30 → 422, ≤500 символов), ручное `GET/PATCH /chats/{id}/summary` (не трогает upto); пины в контексте до summary; миграция-заглушка `memory_embeddings` с `vector(1536)` (pgvector проверен тестом).
