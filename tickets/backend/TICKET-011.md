# TICKET-011 — Messages: отправка + идемпотентность

```meta
Status: DONE (2026-10-05, тесты: 11 passed; job-контракт в 011, генерация в 015)
Sprint: 2
Depends: TICKET-010
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Надёжная отправка без дублей + запуск генерации. Throttle 30/мин.

## Объём
```sql
messages(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
  role VARCHAR(10) NOT NULL CHECK (role IN ('user','assistant','system')),
  content TEXT NOT NULL CHECK (char_length(content) BETWEEN 1 AND 8000),
  tokens_in INT DEFAULT 0, tokens_out INT DEFAULT 0, model_used VARCHAR(60) NULL,
  client_message_id CHAR(36) UNIQUE NOT NULL, status VARCHAR(12) DEFAULT 'done'
    CHECK (status IN ('sending','streaming','partial','done','failed','superseded')),
  parent_id BIGINT NULL REFERENCES messages(id) ON DELETE SET NULL,
  variant_index INT NOT NULL DEFAULT 0, rating SMALLINT NULL CHECK (rating IN (-1, 1)),
  error TEXT NULL, superseded_by BIGINT NULL,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL);
CREATE INDEX idx_messages_chat_id ON messages(chat_id, id);
CREATE INDEX idx_messages_chat_created ON messages(chat_id, created_at);
CREATE INDEX idx_messages_variants ON messages(chat_id, parent_id, variant_index);
```
- `POST /chats/{id}/messages {content, client_message_id(uuid)}` → **202** `{data: {id, status: sending}}`; повтор с тем же uuid → **200** существующее (идемпотентность, `firstOrCreate`); валидация длины; Policy участник; диспатч `GenerateAiReply` (очередь `ai-replies`, тикет 015 — здесь `dispatch` + `Queue::fake`-тест).
  **Message queue (паттерн Open WebUI):** отправка во время активного стрима разрешена — новое user-msg сохраняется,
  второй `GenerateAiReply` ждёт завершения первого (цепочка через Redis-лок `gen:{chatId}`, не параллельные генерации).
- `POST /messages/{userId}/edit {content, client_message_id}` (edit & resubmit, паттерн ChatGPT): только своё user-сообщение;
  старое → `superseded`, новое user-msg + диспатч `GenerateAiReply`; ответы после него тоже `superseded` (ветка пересоздаётся).
- `POST /messages/{id}/rate {value: 1|-1}` (like/dislike): свой чат; повторный rate перезаписывает; пишется в `ai_requests`? Нет —
  хранится на сообщении, агрегаты для будущей настройки. `DELETE` rate — сброс в NULL.
- `POST /chats/{id}/stop`: ставит Redis-флаг `stop:{chatId}` (TTL 60с); `GenerateAiReply` (015) проверяет между чанками
  и завершает сообщение как `partial` + broadcast `message.completed{partial:true}`.
- `DELETE /messages/{id}` (удаление одного сообщения, паттерн ST): только участник чата; soft delete;
  удаление user-сообщения помечает следующие ответы `superseded` (ветка.invalidated), history пересобирается без него;
  удаление последнего assistant-ответа просто убирает его (можно продолжить/перегенерировать).
- `GET /chats/{id}/messages?cursor=&per_page=50` (keyset по id, ASC для ленты; отдаёт активный вариант каждой цепочки + `variants_count`).
- Модерация pre-check — НЕ здесь (тикет 023), но оставить хук `MessagePolicy::canSend()`.

## Acceptance Criteria
- [ ] Двойной POST с одним uuid → 1 запись в БД.
- [ ] 31-е сообщение за минуту → 429. Чужой чат → 403. Пустое/длинное → 422.
- [ ] Job уходит в очередь (assertPushed); отправка во время стрима → второй job в цепочке, не параллельный.
- [ ] Edit чужого сообщения → 403; edit пересоздаёт ветку (старые ответы superseded).
- [ ] Rate дважды → последнее значение; stop ставит флаг (проверка содержимого Redis-ключа).

## Проверки
`test --filter=Message` (идемпотентность, throttle, пагинация курсором).


## Итог выполнения
- Дата: 2026-10-05. 11 тестов MessageTest.
- Что сделано: идемпотентность `client_message_id` (firstOrCreate, повтор → 200, чужой чат → 422); edit&resubmit (ветка superseded); rate/unrate; stop-флаг Redis `stop:{chatId}` TTL 60с; soft delete с инвалидацией ветки; keyset-лента с активными вариантами + `variants_count` (фильтр в SQL-подзапросе); dispatch `GenerateAiReply` (контракт очереди ai-replies; логика — 015); throttle 30/мин.
