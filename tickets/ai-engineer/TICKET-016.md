# TICKET-016 — DetectLocation job (КИЛЛЕР-ФИЧА)

```meta
Status: DONE (2026-10-05, тесты: 6 passed (DetectLocation); всего chat-service 46)
Sprint: 2
Depends: TICKET-007, TICKET-010, TICKET-014, TICKET-015
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Мир сам понимает, где герой, и двигает панель локации вживую.

## Бизнес-контекст
Главная differentiation. Порог уверенности защищает от «прыгающей» карты.

## Объём
- Job `DetectLocation(chatId, triggerMessageId)` (очередь `location-detect`, дешёвая модель `AI_MODEL_CHEAP`, `response_format: json_object`).
- Промт-классификатор:
```text
Ты — классификатор локаций RPG. Верни СТРОГО JSON {location_id:int|null, confidence:0..1, reason:string<=200}.
Локации мира: [{id, name, description}...]. Текущая: {id}. Последние 6 сообщений: [...].
Правила: null если место неясно/вне списка; не выдумывай id; смена только при явном перемещении.
```
- Парсинг: `location_id != current && confidence >= LOCATION_CONFIDENCE_MIN(0.75)` → транзакция `UPDATE chats.current_location_id + INSERT location_events(trigger=ai)` → broadcast `location.changed {chat_id, from, to, location{...}, reason}`. Иначе — `INSERT location_events(to_id=NULL, reason='low_confidence: ...')` для аналитики, без broadcast.
- Таблица (`chat_db`):
```sql
location_events(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
  from_location_id BIGINT NULL, to_location_id BIGINT NULL,
  trigger VARCHAR(10) DEFAULT 'ai' CHECK (trigger IN ('ai','manual','system')),
  confidence NUMERIC(4,3) NULL, reason VARCHAR(500) NULL, message_id BIGINT NULL,
  created_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_locev_chat_created ON location_events(chat_id, created_at);
```
- Ручной override: `POST /chats/{id}/move {location_id}` (trigger=manual, confidence=1.0, Policy участник + проверка location.world == chat.world) + `GET /chats/{id}/location-history` (timeline для правой панели).
- Pest: Fake «я вхожу в тёмный лес» → смена + broadcast; «хм…» → low_confidence без смены; ручной move работает.

## Acceptance Criteria
- [ ] E2E-диалог «выхожу из таверны в лес» меняет `current_location` + событие в WS + строка в `location_events`.
- [ ] Неизвестный id от LLM → без смены, без падения (guard + лог).


## Итог выполнения
- Дата: 2026-10-05. 6 тестов DetectLocationTest (включая «таверна → лес» и «хм… → low_confidence»).
- Что сделано: миграция `location_events`; `DetectLocation` — дешёвая модель, JSON-классификатор через ai-orchestrator, guard неизвестного id, транзакция chat+event при `confidence >= LOCATION_CONFIDENCE_MIN`, broadcast `location.changed`; неуверенные вердикты пишутся с `to_id=null, reason=low_confidence:*`; ручной `POST /chats/{id}/move` (trigger=manual, проверка принадлежности локации миру) + `GET /chats/{id}/location-history`.
