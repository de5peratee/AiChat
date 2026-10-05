# TICKET-007 — Locations: CRUD + is_start + reorder

```meta
Status: DONE (2026-10-05, тесты: 18 passed (Location+Lore), всего 41)
Sprint: 1
Depends: TICKET-005
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Локации мира — сцена для киллер-фичи динамического обновления (016).

## Объём
- Миграция:
```sql
locations(id BIGSERIAL PK, world_id BIGINT NOT NULL REFERENCES worlds(id) ON DELETE CASCADE,
  name VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL,
  description TEXT NOT NULL, image_url VARCHAR(500) NULL, entry_condition TEXT NULL,
  sort_order INT DEFAULT 0, is_start BOOL DEFAULT false, meta JSONB NULL,
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL,
  UNIQUE(world_id, slug));
CREATE INDEX idx_locations_world_sort ON locations(world_id, sort_order) WHERE deleted_at IS NULL;
```
- Slug автогенерация (`Str::slug(name)`, при коллизии `-2`, `-3`), валидация уникальности в скоупе мира → 422 при дубле вручную.
- `is_start`: только одна стартовая — observer/событие сбрасывает остальные в транзакции.
- `PATCH /worlds/{w}/locations/reorder {ordered_ids:[...]}` — транзакция, проверка принадлежности всех id миру, перезапись `sort_order`.
- Сид: 3–5 локаций на мир (первая `is_start=true`, с `entry_condition` вида «показывать, если герой в таверне»).
- **Лор-записи по ключевым словам** (паттерн SillyTavern World Info, см. RESEARCH.md §1; дополнение к классификатору 016, не замена):
```sql
world_lore_entries(id BIGSERIAL PK, world_id BIGINT NOT NULL REFERENCES worlds(id) ON DELETE CASCADE,
  title VARCHAR(120) NOT NULL, content TEXT NOT NULL, keywords TEXT[] NOT NULL,
  enabled BOOL DEFAULT true, priority INT DEFAULT 0, created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now(), deleted_at TIMESTAMPTZ NULL);
CREATE INDEX idx_lore_world ON world_lore_entries(world_id) WHERE deleted_at IS NULL AND enabled = true;
```
  CRUD ` /worlds/{w}/lore` (Policy через world.owner; валидация: keywords ≥1, content 1–2000).
  `LoreInjector::forChat(chat, recentMessages)`: если keyword встретился в последних 6 сообщениях (ILIKE, регистронезависимо)
  → `content` включается в system (сортировка по priority DESC, лимит 3 записи, ≤800 токенов). Используется сборщиком 015.
  Сид: 2–3 записи на мир (напр. keywords `{таверна, эль}` → история таверны).
- **Lore v2-поля (паттерн ST World Info, см. RESEARCH.md §4 — в скоупе MVP как поля + базовое поведение):**
  `always_on BOOL DEFAULT false` (constant-запись: вставляется всегда, напр. «магия требует слов»),
  `probability NUMERIC(4,3) DEFAULT 1.0` (шанс вставки при срабатывании — случайные события),
  `sort_order INT DEFAULT 0` (insertion order: больше = ближе к концу контекста = весомее),
  конфиг инжектора: scan depth 6 сообщений, budget cap 800 токенов на все записи, `always_on` идут первыми.
  Inclusion groups / recursion / vector matching — НЕ в MVP: поля `group_label VARCHAR(50) NULL` добавить в миграцию
  как заглушку с `// TODO v2`, логики не писать.

## Acceptance Criteria
- [ ] Вторая `is_start=true` снимает флаг с первой (тест).
- [ ] `reorder` атомарен (при битой id — откат, 422, порядок не меняется).
- [ ] Чужой reorder → 403.
- [ ] Lore: сообщение со словом-ключом → `LoreInjector` возвращает запись; disabled-запись игнорируется; лимит 3/800 токенов.

## Проверки
`test --filter=Location` (CRUD + is_start + reorder + cascade).

## Итог выполнения
- Дата: 2026-10-05. 18 тестов (LocationTest 9 + LoreTest 9) + сиды 24 локации / 15 lore-записей.
- Что сделано:
  - Миграции `locations` (UNIQUE(world_id,slug), partial-индекс `(world_id,sort_order)`) и `world_lore_entries` (keywords TEXT[], v2-поля `always_on/probability/sort_order/priority/group_label` + CHECK probability 0..1, partial enabled-индекс).
  - Slug автогенерация с суффиксами `-2/-3` (учитывает soft-deleted), ручной дубль → 422; `is_start` единственность через model event в транзакции; `PATCH /worlds/{w}/locations/reorder` — атомарно (lockForUpdate, чужой id → 422 и откат).
  - Lore CRUD + `LoreInjector::forWorld(worldId, recentMessages)`: scan depth 6, always_on первыми, priority DESC, лимит 3 записи, budget 800 токенов (ceil(mb_strlen/4)), probability, disabled игнорируется. Inclusion groups/recursion/vector — заглушка `group_label` (TODO v2).
- Follow-ups: 015 вызывает `LoreInjector` через внутренний эндпоинт world-service (добавить в 015 или 018); UI reorder — 021.
