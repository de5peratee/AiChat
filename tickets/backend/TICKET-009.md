# TICKET-009 — WorldShares + Fork

```meta
Status: DONE (2026-10-05, тесты: 11 passed (WorldShare); chat-share → follow-up в 010)
Sprint: 1
Depends: TICKET-005, TICKET-006, TICKET-007
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Шаринг публичной ссылкой и клонирование чужих public-миров себе.

## Объём
- Миграция:
```sql
world_shares(id BIGSERIAL PK, world_id BIGINT NOT NULL REFERENCES worlds(id) ON DELETE CASCADE,
  share_token CHAR(32) UNIQUE NOT NULL, permission VARCHAR(10) DEFAULT 'view' CHECK (permission IN ('view','fork')),
  created_by BIGINT NOT NULL, expires_at TIMESTAMPTZ NULL,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_shares_world ON world_shares(world_id);
```
- `POST /worlds/{id}/share {permission, expires_at?}` (только owner) → `{url: /s/{token}}`; `GET /s/{token}` — публичный read-only (мир+персоны+локации, БЕЗ owner email и чужих чатов; expired → 410); `DELETE /worlds/{id}/share` — отозвать.
- `POST /worlds/{id}/fork` (мир public или расшаренный с permission=fork): транзакция — копировать world (`"Копия: title"`, owner=me, visibility=private) + всех personas + locations (сохранить is_start/sort_order), вернуть новый id. Большой мир — вынести в Job `ForkWorld` (Horizon), в MVP допустим синхронно + тест времени.
- **Шаринг диалога** (паттерн ChatGPT shared conversation): `POST /chats/{id}/share` (участник чата) → token;
  `GET /shared/chats/{token}` — публичная read-only лента (user+assistant сообщения + название мира/персоны, БЕЗ настроек чата и чужих данных);
  `DELETE /chats/{id}/share` — отозвать. Таблица (`chat_db`):
```sql
chat_shares(id BIGSERIAL PK, chat_id BIGINT NOT NULL REFERENCES chats(id) ON DELETE CASCADE,
  share_token CHAR(32) UNIQUE NOT NULL, created_by BIGINT NOT NULL,
  expires_at TIMESTAMPTZ NULL, created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
```
- Pest: share flow, expired 410, fork копирует N персон/локаций 1-в-1, чужой private fork → 403; chat-share открывает ленту без логина, отозванный token → 404.

## Итог выполнения
- Дата: 2026-10-05. 11 тестов WorldShareTest; сквозной smoke через gateway (share → public view → fork вторым юзером).
- Что сделано:
  - Миграция `world_shares` (token CHAR(32) UNIQUE, permission CHECK view/fork, expires_at, индекс world) + `WorldShare`/`WorldShareService`.
  - `POST /worlds/{id}/share` (owner, перевыпуск = отзыв старого) → `{token, url: FRONTEND_URL/s/{token}, permission, expires_at}`; `DELETE` — отзыв; `GET /v1/s/{token}` публично: мир + локации + персоны **только питч, без definition/backstory/greetings/примеров** (RESEARCH §2), expired → 410, отозванный → 404. Gateway проксирует `/v1/s/*` без auth.
  - `POST /worlds/{id}/fork`: public/owner — свободно, закрытый мир — только с активным fork-токеном; транзакция копирует world («Копия: …», private, owner=me) + персоны + локации (is_start/sort_order сохранены) + lore 1-в-1.
- **Отклонение (follow-up)**: chat-share (`POST /chats/{id}/share`, `GET /shared/chats/{token}`, `DELETE`, миграция `chat_shares` с FK на chats) **перенесён в TICKET-010** — таблицы `chats` в chat-service ещё нет (Sprint 2), FK-миграцию нельзя создать раньше. Контракт и структура зафиксированы в тикете; gateway уже маппит ресурс `shared` → chat-service.
- Проверки: 63 теста world-service, 13 gateway, smoke (forker@demo.local получил private-копию с 1/1 персонами/локациями).
