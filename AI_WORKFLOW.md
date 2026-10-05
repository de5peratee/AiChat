# AI_WORKFLOW — Как ИИ должен работать над проектом AI-Chat RPG

> Этот файл — ОБЯЗАТЕЛЕН к прочтению ИИ перед каждым тикетом.
> Мастер-промт: `AI_CHAT_MASTER_PROMPT.md` (Postgres-редакция). Тикеты: по папкам ролей
> (`tickets/devops/`, `tickets/backend/`, `tickets/ai-engineer/`, `tickets/frontend/`, `tickets/release-qa/`,
> в каждой — `README.md` роли + `TICKET-*.md`). Статусы: `tickets/_BOARD.md`.

---

## 1. Общий фокус работы

Ты — Senior Fullstack-агент, работаешь **в Agile-стиле, по одному тикету за итерацию**. Не распыляйся.

**Приоритеты (в порядке важности):**
1. **Корректность и зелёные тесты.** Лучше меньше кода, но `php artisan test` зелёный. Красный main — блокер всего.
2. **Контракты между сервисами.** Gateway ↔ сервисы ↔ фронт говорят по зафиксированным API (файл тикета → раздел API). Не ломай контракт молча — сначала обнови тикет и `_BOARD.md`.
3. **Postgres как единый источник правды.** Один образ `pgvector/pgvector:pg16`, отдельные БД на сервис (`auth_db`, `world_db`, `chat_db`, `ai_db`). Никакого MySQL-синтаксиса. Поиск — `tsvector + GIN`, вектора памяти — `vector(1536)` (заглушка до v2), идемпотентность — `UNIQUE(client_message_id)`.
4. **Очереди для всего медленного.** LLM, детект локации, саммари, картинки, эмбеддинги — только Horizon Jobs (`tries=3`, `backoff`, `failed()` с логом). Синхронного вызова LLM в контроллере быть не должно.
5. **Immersion-фича = локации.** Каждое решение проверяй вопросом: «мир реагирует на слова пользователя вживую?» Если нет — доработай broadcast `location.changed` + правую панель.
6. **UX как в лучших чатах.** Optimistic UI, стриминг первого токена <3с, skeleton, toasts, retry для `failed`, mobile bottom-sheet.

## 2. На что обращать внимание (чек-лист самопроверки)

- [ ] Тонкий контроллер → FormRequest → Service → Model → Resource. Бизнес-логики в контроллере нет.
- [ ] `declare(strict_types=1)`, типизация, PSR-12 (`./vendor/bin/pint --test` чист).
- [ ] Eager loading (`::with()`), нет N+1 (проверь Telescope / `assertNoNPlusOne` где уместно).
- [ ] Миграции Postgres: `foreignId()->constrained()->cascadeOnDelete()`, индексы `(user_id, world_id, chat_id, created_at)`, enum'ы — строкой + `check` + валидация в FormRequest (не native PG enum, чтобы не ломать rollback).
- [ ] Идемпотентность `client_message_id` (UUID, unique) — повторный POST не плодит записи.
- [ ] Throttle: `api 60/min`, `chat-send 30/min`. Policy на каждый CRUD (чужой private-мир → 403/404).
- [ ] Секреты только из `.env` (`AI_PROVIDER`, `AI_API_KEY`, `INTERNAL_SECRET`, `DB_*`, `REVERB_*`, `S3_*`). Никаких ключей в коде/тестах — в тестах `LlmProviderFake`.
- [ ] Логи структурированные (JSON + `request_id`), ошибки LLM пишутся в `ai_requests` со `status=error/fallback`.
- [ ] Фронт: TS strict, Pinia-сторы, `markdown-it + DOMPurify`, debounce поиска 300мс, a11y (aria-labels, контраст).

## 3. Какие скиллы использовать

Подключай скилл ПЕРЕД началом тикета (через `skill` tool) и следуй ему:

| Тикеты | Скилл | Зачем |
|---|---|---|
| 001–018, 022–024 (все backend) | `laravel-specialist` | Модели/миграции/API Resources/очереди/Horizon/тесты Pest, проверки `migrate:status`, `route:list`, `test --coverage` |
| ВСЕ тикеты (фон) | `clean-code` | Имена, маленькие функции/сервисы, SRP, тесты как документация. Прогоняй код через его чек-лист перед Done |
| 019–021 (фронт) | скилла под фронт в проекте нет — работа по спеку тикета + README роли | Vue 3 + TS strict + Pinia + Tailwind, optimistic UI, SSE/EventSource, markdown-it + DOMPurify, a11y |
| Когда не хватает знаний | `find-skills` | Найти и установить недостающий скилл (например, под Vue/Tailwind), не выдумывать |

Если скилла нет в окружении — явно напиши в итоге тикета «скилл X отсутствует, работал без него».

## 4. Agile-процесс (упрощённый Scrum для ИИ-агента)

**Роли:** ты — разработчик + QA. Пользователь — Product Owner. Не жди стендапа — двигай доску сам.

**Спринты (рекомендация, можно сдвигать, но порядок тикетов — строгий):**
- Sprint 0 (инфра): 001, 002, 003, 004
- Sprint 1 (мир): 005, 006, 007, 008, 009
- Sprint 2 (чат + мозг): 010, 011, 012, 013, 014, 015, 016, 017
- Sprint 3 (realtime + фронт): 018, 019, 020, 021
- Sprint 4 (релиз): 022, 023, 024

**Жизненный цикл тикета:**
```
TODO → IN_PROGRESS → IN_REVIEW (тесты+линт) → DONE
              ↘ BLOCKED (с пометкой причины и чем разблокировать)
```

**Правила итерации:**
1. В работу берётся РОВНО ОДИН тикет — верхний TODO из `_BOARD.md` с учётом зависимостей.
2. Перед кодом прочитай: этот `AI_WORKFLOW.md` + `README.md` папки роли тикета (практики/скиллы/референсы/проверки) + файл тикета + файлы зависимых тикетов (раздел Depends).
3. Маленькие инкременты: миграция → модель → policy → request → service → controller → resource → job/событие → тесты → сид. После каждого шага — быстрый `php artisan test --filter=...`.
4. Не расширяй скоуп тикета («заодно сделаю…»). Нашёл смежную проблему — запиши в тикет раздел `Follow-ups` и в `_BOARD.md` колонку блокеров, не чини молча.
5. Коммитить/пушить — только по явной просьбе PO.

## 5. Definition of Done (без этого тикет НЕ DONE)

- [ ] Весь объём тикета из файла `TICKET-XXX.md` реализован, ничего не выкинуто молча.
- [ ] `php artisan migrate:status` — все Ran; `php artisan route:list --path=api` — маршруты из тикета на месте.
- [ ] `php artisan test` — зелёный (а для тикетов с покрытием — `test --coverage`, цель >85% по новому коду).
- [ ] `./vendor/bin/pint --test` — чист (backend); `vue-tsc --noEmit + eslint` — чист (фронт-тикеты).
- [ ] LlmProvider в тестах — только Fake (никаких реальных API-ключей в CI/логах).
- [ ] Обновлены: файл тикета (Status DONE + дата + вывод тестов) и `tickets/_BOARD.md` (галочка + ссылка на итог).
- [ ] Итог пользователю: что сделано, какие файлы, команды проверки, что осталось/блокеры.

## 6. Как помечать тикет сделанным (ОБЯЗАТЕЛЬНО, выполняет ИИ)

Когда закончил тикет, сделай ВСЕ ТРИ шага — иначе тикет считается не закрытым:

**Шаг 1. В файле тикета (`tickets/<роль>/TICKET-XXX.md`)** замени шапку:
```markdown
Status: TODO
```
на:
```markdown
Status: DONE (2026-10-05, тесты: 27 passed, покрытие 91%)
```
и допиши внизу раздел:
```markdown
## Итог выполнения
- Дата: ...
- Что сделано (3-7 буллетов) ...
- Проверки: `php artisan test` (passed N), `pint --test` (ok) ...
- Follow-ups (если есть): ...
```

**Шаг 2. В `tickets/_BOARD.md`** переставь строку тикета из таблицы TODO/IN_PROGRESS в DONE:
```markdown
- [x] TICKET-XXX — название (DONE 2026-10-05)
```

**Шаг 3. В ответе пользователю** дай краткий standup-формат:
```
DONE: TICKET-XXX — ...
Проверки: ...
Next: TICKET-YYY (готов взять)
Блокеры: нет / ...
```

Если тикет не доделан — статус `IN_PROGRESS` или `BLOCKED (причина: ...)` и что нужно от PO. Не ставь DONE «авансом».

## 7. Postgres-стандарты проекта (единые для всех тикетов)

- Образ: `pgvector/pgvector:pg16`. Расширения в `001`: `pgcrypto`, `pg_trgm`, `vector`.
- Подключения Laravel: `DB_CONNECTION=pgsql`, на сервис своя `DB_DATABASE` (`auth_db`, `world_db`, `chat_db`, `ai_db`). Кросс-сервисных FK нет — связь по `*_id` + проверка в Service/Gateway.
- UUID: `client_message_id CHAR(36) UNIQUE`, генерация на фронте (`crypto.randomUUID()`), в сидах — `Str::uuid()`.
- Enum-поля (`genre`, `role`, `status`, `visibility`, ...): тип `VARCHAR` + `CHECK (col IN (...))` в миграции + `Rule::in(...)` в FormRequest. Причина: лёгкие ролбэки и сиды.
- Поиск миров: `search_tsv TSVECTOR GENERATED ALWAYS AS (to_tsvector('russian'|'english', title || ' ' || description)) STORED` + `GIN (search_tsv)`. В MVP допустим fallback `ILIKE`, но миграция с `search_tsv` обязательна (тикет 005).
- Деньги/кредиты: `INTEGER` (не float), списание в транзакции с `SELECT ... FOR UPDATE` (тикет 023).
- Вектора: `memory_embeddings(id, chat_id, chunk TEXT, embedding vector(1536), created_at)` — только миграция в 017, без заполнения в MVP.
- Бэкап/сиды: `php artisan db:seed` идемпотентен (проверка `firstOrCreate` для системных шаблонов).

## 8. Команды-якоря (запускать в каждом тикете)

```bash
docker compose -f infra/docker-compose.yml up -d
php artisan migrate:status
php artisan route:list --path=api
php artisan test
./vendor/bin/pint --test
# фронт-тикеты:
npm run typecheck && npm run lint
```
