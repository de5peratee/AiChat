# TICKET-107 — chat: переключение ветки варианта инвалидирует поздние сообщения

```meta
Status: DONE (2026-10-06, chat-service 111 passed, analyse OK)
Sprint: 32
Depends: —
Skills: laravel-specialist
Estimate: M
```

## Проблема
Переключение предыдущего ответа ИИ на другую ветку (вариант 7 → 6) меняло только отображение:
поздние сообщения оставались, а контекст всё равно использовал `max(variant_index)`.
Выбор варианта был чисто локальным состоянием фронта, без персистентности на бэке.

## Объём
1. `POST /messages/{message}/select-variant` + `MessageService::activateVariant`:
   выбранный вариант становится активным, остальные варианты группы и **все сообщения после группы**
   уходят в `superseded` (транзакция).
2. `Message::activeVariants` — учитывать `status <> superseded` (активен последний не-архивный вариант).
3. `GenerateAiReply::saveAssistant` — `variant_index = max+1` (устойчиво к выбору веток).
4. `variants()` — `active` по не-архивному максимуму.
5. Frontend `selectVariant` — вызывает API, перезагружает сообщения/варианты, фиксирует выбор.

## Acceptance Criteria
- [x] Выбор ранней ветки убирает поздние сообщения и делает вариант активным для контекста.
- [x] Свайпы и перегенерация продолжают работать.
- [x] Тесты + `composer analyse` зелёные.

## Risk
Средний: инвалидация необратима (сообщения архивируются, не удаляются) — осознанный выбор ветки.

## Итог выполнения
- `MessageService::activateVariant` (транзакция): выбранный — `done`, siblings и `id > max(variant id группы)` — `superseded`.
- `Message::activeVariants` теперь исключает `superseded` из max-подзапроса → выбранный становится активным.
- `saveAssistant` — `max(variant_index)+1`.
- Route + контроллер + `variants.active`. Тесты: активация/архивация/лента, отказ для user-сообщения,
  контекст использует выбранный вариант.
- Frontend `selectVariant` (async) — в коммите 491b943.
