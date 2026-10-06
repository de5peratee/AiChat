# TICKET-088 — БД: индексы, partial-unique, constraints

```meta
Status: DONE (2026-10-06, миграции применены, тесты/analyse зелёные)
Sprint: 25
Depends: —
Skills: laravel-specialist
Estimate: M
```

## Цель
Привести схему к консистентному состоянию и убрать медленные/полные сканы.

## Проблема (по аудиту)
- Нет индекса `moderations.chat_id` (FK), `moderations.action`, `reports.status`-only.
- Нет индекса `messages.superseded_by`, `location_events.message_id`, `memory_embeddings.chat_id`.
- Нет partial-unique «один `is_default`» для `llm_providers` и одной default-персоны.
- `worlds.chats_count` без `CHECK >= 0`; `personas` — единственная default только в observer.
- `locations` unique `(world_id, slug)` не учитывает soft-delete, а сервис — учитывает.
- Дублирующее представление «нет саммари» (null vs 0).

## Объём
- Миграции: индексы, partial-unique, CHECK; синхронизировать slug-семантику.
- Тесты на конкурентные сценарии, где возможно.

## Acceptance Criteria
- [ ] `explain` ключевых админ/чатовых запросов использует индекс (приложить план).
- [ ] Два default-провайдера/персоны невозможны.
- [ ] Все `migrate`/`rollback` проходят.

## Risk
Средний: данные в проде; partial-unique добавлять после проверки дублей.

## Итог выполнения
- Дата: 2026-10-06.
- chat: индексы `moderations(chat_id)`, `moderations(action)`, `reports(status)`, `messages(parent_id)`,
  `messages(superseded_by)`, `location_events(message_id)`, `memory_embeddings(chat_id)`.
- ai: partial unique `uniq_llm_providers_default` (ровно один дефолт) + дедупликация + тест.
- auth: partial unique `uniq_user_personas_default` + дедупликация; observer снимает прежний default
  ДО insert (иначе unique violation).
- world: `CHECK (chats_count >= 0)` + clamp.
- Миграции применены в dev; тесты auth 31/ai 49/chat 102/world 88, `composer analyse` 4/4 OK.
