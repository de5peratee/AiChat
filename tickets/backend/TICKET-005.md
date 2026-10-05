# TICKET-005 — World-service: CRUD миров (Postgres FTS)

```meta
Status: DONE (2026-10-05, тесты: 11 passed + сиды)
Sprint: 1
Depends: TICKET-001
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Сердце конструктора: миры + автогенерация system_prompt + Postgres-поиск.

## Бизнес-контекст
Мир = сеттинг + правила + тон. Владелец редактирует, остальные видят только public. `chats_count` — counter-cache для карточек.

## Объём
- Подключение `pgsql, DB_DATABASE=world_db`. `owner_id` — BIGINT без FK (кросс-сервис, валидируется через auth-service/gateway, проверить `users` нельзя напрямую!).
- Миграция:
```sql
worlds(id BIGSERIAL PK, owner_id BIGINT NOT NULL, title VARCHAR(150) NOT NULL,
  tagline VARCHAR(120) NULL, genre VARCHAR(20) NOT NULL CHECK (genre IN ('fantasy','scifi','cyberpunk','horror','romance','history','custom')),
  tags TEXT[] NOT NULL DEFAULT '{}',
  description TEXT NOT NULL, rules TEXT NULL, tone VARCHAR(30) DEFAULT 'epic',
  system_prompt TEXT NOT NULL, cover_image_url VARCHAR(500) NULL,
  visibility VARCHAR(10) DEFAULT 'private' CHECK (visibility IN ('private','public','unlisted')),
  nsfw BOOL DEFAULT false, is_featured BOOL DEFAULT false, chats_count INT DEFAULT 0,
  search_tsv TSVECTOR GENERATED ALWAYS AS (to_tsvector('english', coalesce(title,'') || ' ' || coalesce(tagline,'') || ' ' || coalesce(description,'') || ' ' || array_to_string(tags, ' '))) STORED,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL);
CREATE INDEX idx_worlds_owner ON worlds(owner_id);
CREATE INDEX idx_worlds_vis_genre ON worlds(visibility, genre) WHERE deleted_at IS NULL;
CREATE INDEX idx_worlds_search ON worlds USING GIN (search_tsv);
CREATE INDEX idx_worlds_tags ON worlds USING GIN (tags);
```
- `WorldPolicy` (view: public или owner/admin; manage: owner/admin), `StoreWorldRequest` (title 3–150, genre Rule::in, visibility, nsfw bool), `WorldService::buildSystemPrompt()` (жанр+лор+правила+тон → текст), `WorldResource`.
- Маршруты: `GET /worlds?genre=&tag=&search=&per_page=20` (фильтр `tag` = пересечение `tags @> ARRAY[?]`; public-кэш Redis 60с `worlds:public:*`; поиск: `whereRaw("search_tsv @@ plainto_tsquery('english', ?)")`, fallback `ILIKE` при пустом), `POST /worlds`, `GET/PATCH/DELETE /worlds/{id}` (soft delete).
- Сид 6 миров по жанрам (owner = demo-user).

## Acceptance Criteria
- [ ] CRUD зелёный; чужой PATCH private → 403; `?search=таверна` находит (FTS по title+tagline+description+tags); `?tag=cozy-mystery` фильтрует.
- [ ] `system_prompt` собирается и пересобирается при PATCH лора (если не было ручного override — флаг `system_prompt_customized`? в MVP: всегда пересобирать + тест).
- [ ] Pest: policy, валидация (tagline ≤120, tags — массив строк kebab-case), FTS-поиск, фильтр по тегу, пагинация.

## Проверки
`migrate:status` · `route:list --path=api` · `test --filter=World`

## Итог выполнения
- Дата: 2026-10-05. 11 тестов WorldTest + сиды 6 миров по жанрам (owner=user@demo.local).
- Что сделано:
  - Миграция `worlds`: кросс-сервисный `owner_id` BIGINT без FK, `tags TEXT[]` + GIN, CHECK на genre/visibility, partial-индексы `(visibility,genre)` и `owner_id`.
  - FTS: колонка `search_tsv` заполняется триггером (GENERATED-колонка невозможна: `array_to_string`/`to_tsvector` не immutable в pg16-образе) + GIN; `scopes search()` с `plainto_tsquery` и fallback ILIKE при пустом tsquery, `withTag()` через `tags @> ARRAY[?]`, `visibleTo()`.
  - Слои: `WorldService::buildSystemPrompt()` (жанр+лор+правила+тон, пересобирается при PATCH), FormRequests (tagline ≤120, tags kebab-case ≤10, genre Rule::in), `WorldPolicy` (view public/owner, manage owner), `WorldResource`; public-каталог кэшируется в Redis 60с (`worlds:public:*`).
  - Identity: middleware `ResolveIdentity` читает `X-User-Id/X-User-Is-Admin` от gateway; прямой доступ без заголовков = гость.
- Плюс скелет: `GET /health` уже был в 001; `PgTextArray` каст для TEXT[] создан здесь (используется в 006/007).
- Отклонения: имя миграционной колонки `search_tsv` заполняется триггером, а не generated — задокументировано в миграции.
- Follow-ups: Free-лимит «3 мира» — TICKET-023; MinIO-обложки — после разблокировки профиля media.
