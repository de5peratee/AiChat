# TICKET-010 — Chat-service: создание чата + snapshot

```meta
Status: DONE (2026-10-05, тесты: 13 passed)
Sprint: 2
Depends: TICKET-003, TICKET-005, TICKET-006, TICKET-008
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Старт диалога: чат привязан к миру+персоне+шаблону, system заморожен в snapshot.

## Бизнес-контекст
Смена шаблона «на лету» не должна ломать историю — поэтому snapshot. `current_location = world.is_start`.

## Объём (БД `chat_db`, `owner_id/world_id/persona_id` — BIGINT без FK, кросс-сервис!)
```sql
chats(id BIGSERIAL PK, user_id BIGINT NOT NULL, world_id BIGINT NOT NULL, persona_id BIGINT NULL,
  prompt_template_id BIGINT NULL, title VARCHAR(150) DEFAULT 'Новый чат',
  current_location_id BIGINT NULL, prompt_snapshot JSONB NOT NULL DEFAULT '{}',
  summary TEXT NULL, summary_upto_message_id BIGINT NULL, settings JSONB NULL,
  last_message_at TIMESTAMPTZ NULL, created_at TIMESTAMPTZ DEFAULT now(),
  updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL);
CREATE INDEX idx_chats_user_last ON chats(user_id, last_message_at DESC) WHERE deleted_at IS NULL;
CREATE INDEX idx_chats_world ON chats(world_id);
-- Заглушка под групповые чаты v2 (НЕ использовать в MVP, см. RESEARCH.md §7):
-- chat_participants(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
--   persona_id BIGINT NOT NULL, join_order INT DEFAULT 0, created_at TIMESTAMPTZ DEFAULT now());
```
- `settings` резервирует ключ `custom_system_append` (advanced override системного промта юзером, как Janitor Advanced Prompt) — v2, в MVP игнорируется.
- `POST /chats {world_id, persona_id?, prompt_template_id?}`: проверки доступа (мир свой или public — запрос в world-service через internal HTTP + кэш 60с; persona принадлежит миру; шаблон виден юзеру) → `current_location_id = is_start` → `prompt_snapshot = {rendered_system, temperature, top_p, max_tokens, model, world_version...}` → создать первое assistant-сообщение = `persona.greetings[0]` (или дефолт из 006) → инкремент `worlds.chats_count` (internal call/очередь).
- `GET /chats` (свои, `with` агрегаты: world title, persona name, currentLocation, messages_count, last excerpt), `GET /chats/{id}` (Policy участник), `PATCH /chats/{id}` (`title`, `settings`, смена модели mid-chat: `prompt_template_id`/`model` — пересобрать `prompt_snapshot` для БУДУЩИХ ответов, история не переписывается; паттерн ChatGPT model selector, см. RESEARCH.md §1), `DELETE` (soft).
- `ChatResource` с вложенными `world/persona/current_location`.

## Acceptance Criteria
- [ ] Чужой private-мир → 403; несуществующая persona → 422.
- [ ] Snapshot содержит rendered system на момент создания (смена шаблона мира позже чат не меняет — тест); PATCH с новой моделью обновляет snapshot, старые сообщения нетронуты.
- [ ] Greeting-персоны (`greetings[0]`) появляется как первое сообщение.

## Проверки
`test --filter=Chat` (создание, policy, snapshot-freeze, пагинация).


## Итог выполнения
- Дата: 2026-10-05. Chat-service (8083, `chat_db`): чаты, snapshot, greeting, chat-share. 13 тестов.
- Что сделано: миграции `chats`/`messages`/`chat_shares` (индексы под сайдбар и keyset); `WorldClient` (internal HTTP, кэш 60с) + `ResolveIdentity`; `ChatSnapshotBuilder` (заморозка rendered system, PATCH template/model пересобирает для будущих ответов, история не трогается); greeting = `persona.greetings[0]` (дефолт 006); counter-cache `worlds.chats_count` ±1; CRUD + `ChatPolicy`; внутренняя ручка `GET /internal/chats/{id}/members` (для realtime, follow-up 004).
- Отклонение инфры: Horizon живёт в chat-service (владелец chat_db и job'ов), compose-сервис `horizon` перенацелен (profiles sprint2).
- Проверки: 13 тестов; smoke через gateway создал чат с локацией/персоной/миром.
