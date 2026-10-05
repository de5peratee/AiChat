# TICKET-006 — Personas: CRUD + greeting

```meta
Status: DONE (2026-10-05, тесты: 10 passed + сиды 2–3 персоны/мир)
Sprint: 1
Depends: TICKET-005
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Личности ИИ внутри мира (NPC): имя, трейты характера, стиль речи, бэкстори, приветствие.

## Объём
- Миграция (`world_db`):
```sql
personas(id BIGSERIAL PK, world_id BIGINT NOT NULL REFERENCES worlds(id) ON DELETE CASCADE,
  name VARCHAR(100) NOT NULL, tagline VARCHAR(80) NULL, tags TEXT[] NOT NULL DEFAULT '{}',
  avatar_url VARCHAR(500) NULL, description TEXT NULL CHECK (char_length(description) <= 500),
  personality TEXT NOT NULL, speaking_style VARCHAR(255) NOT NULL DEFAULT 'нейтральный',
  backstory TEXT NULL, relationships TEXT NULL, behavioral_rules TEXT NULL,
  definition TEXT NOT NULL, dialogue_examples JSONB NULL, greetings JSONB NOT NULL DEFAULT '[]',
  voice_notes VARCHAR(255) NULL,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL);
CREATE INDEX idx_personas_world ON personas(world_id) WHERE deleted_at IS NULL;
```
- Nested маршруты `/worlds/{world}/personas` (+ `GET/POST`, `PATCH/DELETE /personas/{id}`), Policy через `world.owner_id`.
- Аватар: URL или upload → MinIO (S3 driver, `avatars/xxx.jpg`, валидация image max 2MB).
- `PersonaService::buildDefinition()`: собирает `definition` в порядке identity → personality → voice → rules → backstory → relationships
  (front-load: модель внимательнее к началу; гайд https://support.character.ai/hc/en-us/articles/50609183646875-5-Character-Definition).
  Плейсхолдеры `{{char}}`/`{{user}}` разрешены в definition/greetings и резолвятся при сборке контекста (тикет 015).
- `greetings`: массив 1–5 стартовых сцен; `greetings[0]` используется в 010 как первое сообщение чата; если пусто — дефолт
  «Оглядись и расскажи, где ты…» (quick-replies задаются фронтом). Валидация: каждый greeting 1–4096 символов, не навязывает
  действия юзера (проверяется ревью, не кодом — подсказка в API-доке).
- Сид: 2–3 персоны на каждый мир из 005 (с tagline, description-питчем, definition, 2 примерами диалогов, 2 greetings).
- **Петля качества для создателя** (паттерн Chai rating→итерация, см. RESEARCH.md §11): `GET /worlds/{w}/personas/{p}/feedback`
  (owner мира) → агрегат по `messages.rating` ответов персоны: `{likes, dislikes, rate_7d: [...], top_liked_excerpt}`.
  Материализованное представление/кэш Redis 10 мин (не считать на лету по миллионам строк). Тест: 3 like + 1 dislike → агрегат верен.

## Acceptance Criteria
- [ ] Не-owner → 403 на создание; удаление мира каскадит персон.
- [ ] Upload аватара складывается в MinIO и отдаётся URL.
- [ ] 6-й greeting → 422; пустой greetings → чат стартует с дефолта (проверка в 010).
- [ ] Pest: nested CRUD + каскад + валидация (name/definition/greetings[0] required, tagline ≤80, description ≤500).

## Итог выполнения
- Дата: 2026-10-05. 10 тестов PersonaTest + сиды 2–3 персоны на каждый мир.
- Что сделано:
  - Миграция `personas`: CHECK description ≤500, `greetings` JSONB default `[]`, partial-индекс по живому миру.
  - `PersonaService::buildDefinition()` в порядке identity → personality → voice → rules → backstory → relationships (front-load); плейсхолдеры `{{char}}/{{user}}` сохраняются для 015.
  - Nested CRUD + `PersonaPolicy` (view public/owner, manage owner); 6-й greeting → 422, пустые greetings → дефолт «Оглядись и расскажи, где ты…».
  - Upload аватара: **отклонение от тикета** — MinIO-профиль недоступен (registry не отдаёт образ, см. README), используется локальный `public`-диск (`AVATAR_DISK=public`, URL `/storage/avatars/...`); смена на s3 — одна env-переменная после разблокировки MinIO.
  - Каскад мягкого удаления мира → персоны (model event в `World::deleting`).
  - `GET /worlds/{w}/personas/{p}/feedback` (owner) — агрегат из Redis-кэша 10 мин `persona:feedback:{id}`; заполняет 011/023.
- Follow-ups: MinIO-диск для аватаров к TICKET-023; `persona_feedback_stats`-материализация — 011/023.
