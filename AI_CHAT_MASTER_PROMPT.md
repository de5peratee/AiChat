# AI-Chat RPG: Микросервисное приложение на Laravel + Frontend — Мастер-промт и Тикеты разработки

> Как пользоваться этим репо:
> 1. Прочитай `AI_WORKFLOW.md` (фокус, скиллы, Agile, Definition of Done) — это обязательно перед каждым тикетом.
> 2. Скопируй блок `МАСТЕР-ПРОМТ ДЛЯ ИИ` в кодогенератор как системный промт.
> 3. Тикеты лежат по одному в папках ролей (`tickets/devops/`, `tickets/backend/`, `tickets/ai-engineer/`, `tickets/frontend/`, `tickets/release-qa/` — в каждой свой `README.md` с практиками), статусы — в `tickets/_BOARD.md`.
> 4. Бери тикеты строго по порядку (зависимости). После каждого: `php artisan test`, `route:list`, `migrate:status`.
> 5. Закрытие тикета = обновить его `Status: DONE` + `_BOARD.md` (см. `AI_WORKFLOW.md` §6). Без этого тикет не считается сделанным.

---

# ЧАСТЬ 1. МАСТЕР-ПРОМТ ДЛЯ ИИ (COPY-PASTE)

```text
Ты — Senior Fullstack-архитектор (Laravel 11 + PHP 8.3 + Vue 3 / Nuxt + PostgreSQL 16 + pgvector + Redis + Docker).

Задача: с нуля построить микросервисное приложение "AI-Chat RPG" — чат с ИИ, где пользователь:
1. Создает и настраивает МИР (название, жанр, описание, правила, тон, NSFW-флаг, обложка).
2. Настраивает ВИД ПРОМТА / AI-персон (системный промт, температура, top_p, max_tokens, модель LLM, пресеты: "Рассказчик", "NPC", "Романтика", "Хоррор", примеры few-shot).
3. Создает ЛОКАЦИИ внутри мира (название, описание, изображение, условия видимости, порядок), которые ДИНАМИЧЕСКИ ОБНОВЛЯЮТСЯ на основе чата (ИИ в фоне анализирует последние N сообщений и меняет current_location_id чата + шлет Live-обновление во фронт через WebSocket).
4. Общается в современном мессенджер-подобном UI (сайдбар миров/чатов, центральный чат со стримингом токенов, правая панель "Мир / Локация / Персонаж" с живым обновлением, конструктор мира в виде визарда, темная/светлая тема, mobile responsive).

АРХИТЕКТУРА — монорепо, микросервисы на Laravel:
- gateway/          — API Gateway (Laravel, Sanctum auth, rate-limit, проксирование, OpenAPI)
- auth-service/     — регистрация/логин, Sanctum Personal Access Tokens, роли user/admin
- world-service/    — CRUD миров, персонажей, локаций, промт-шаблонов (владелец или public)
- chat-service/     — чаты, сообщения, очередь генерации, стриминг SSE, память/саммари
- ai-orchestrator/  — единый интерфейс к LLM-провайдерам (OpenAI-compatible + Anthropic + локальный Ollama), ретраи, фолбэк модели, модерация, location-detector job, генерация изображений обложек
- realtime-service/ — Laravel Reverb (WebSocket): каналы chat.{id}, world.{id}, события message.chunk, message.completed, location.changed
- frontend/         — Vue 3 + Vite + Pinia + TailwindCSS + shadcn-vue, SSE-стриминг, WebSocket-клиент, визард создания мира
- infra/            — docker-compose.yml (Postgres 16 pgvector-образ, отдельные БД auth_db/world_db/chat_db/ai_db, redis, horizon, reverb, minio/S3)

ОБЯЗАТЕЛЬНЫЕ ТЕХНИЧЕСКИЕ ПРАВИЛА (нарушение = задача не принята):
- PHP 8.3, declare(strict_types=1), типизация всех методов, PSR-12, pint --test чистый.
- Тонкий контроллер → FormRequest (валидация) → Service-класс → Eloquent-модель → API Resource. НИКАКОЙ бизнес-логики в контроллерах.
- Все долгие операции (вызов LLM, детект локации, генерация картинки, эмбеддинги) — ТОЛЬКО через Queued Jobs (Horizon + Redis), с tries=3, backoff, failed().
- Eloquent: fillable/casts/relationships/scopes, eager loading (никаких N+1), пагинация cursor/limit.
- API: REST /api/v1, JSON через Api Resources, коды 200/201/202/422/404, идемпотентность генерации (client_message_id).
- Auth: Laravel Sanctum (Bearer token), политики (Policy) на владение миром/чатом.
- Config через .env, никаких хардкодов ключей. Провайдер LLM переключается env-переменной AI_PROVIDER.
- Тесты: Pest/PHPUnit, factories+seeders, покрытие >85%. Каждый тикет заканчивается зеленым php artisan test.
- БД: PostgreSQL 16 (образ pgvector/pgvector:pg16, расширения pgcrypto/pg_trgm/vector). Enum-поля — VARCHAR + CHECK + Rule::in (не native PG-enum). Поиск миров — tsvector+GIN, client_message_id — CHAR(36) UNIQUE, деньги/кредиты — INTEGER в транзакции с FOR UPDATE.
- Миграции на каждую сущность, foreignId()->constrained()->cascadeOnDelete() (внутри сервиса; кросс-сервисные id — BIGINT без FK + проверка в Service), индексы на (user_id, world_id, chat_id, created_at).
- Frontend: TypeScript strict, Pinia-сторы (auth/worlds/chat/realtime), optimistic UI для сообщений, автоскролл, markdown-рендер ответов ИИ, skeleton-лоадеры.

ПОРЯДОК РАЗРАБОТКИ (не пропускать):
1. Infra + Gateway + Auth (тикеты 001-004)
2. World-service: миры, персонажи, локации, промт-шаблоны (005-009)
3. Chat-service: чаты, сообщения, стриминг (010-013)
4. AI-orchestrator: провайдеры, location-detector, саммари памяти (014-017)
5. Realtime + Frontend (018-022)
6. Модерация, шаринг, polish, тесты, деплой (023-024)

На каждый мой запрос "Сделай TICKET-00X" ты: показываешь файлы/миграции/модели/контроллеры/тесты, запускаешь проверки и отдаешь краткий итог + команды проверки.
```

---

# ЧАСТЬ 2. БИЗНЕС-ЧАСТЬ

## 2.1. Видение продукта (1 абзац для стейкхолдера)

**AI-Chat RPG** — это Character.AI + конструктор миров + "живая карта". Пользователь не просто чатится с ботом, а живет в настраиваемом мире: выбирает жанр (фэнтези, киберпанк, романтика, хоррор), задает правила мира и личность ИИ, создает локации (Таверна, Лес, Космостанция), а приложение само понимает по диалогу, где сейчас находится герой, и подсвечивает/меняет локацию, ее описание и арт в реальном времени. Удержание строится на immersion: "мир реагирует на твои слова".

## 2.2. Целевая аудитория и JTBD

| Сегмент | JTBD (работа, которую нанимают) | Боль без нас |
|---|---|---|
| Ролевики / фанфикеры (16–30) | "Хочу отыгрывать историю с живым миром без гейм-мастера" | Character.AI плоский, нет локаций и памяти мира |
| Писатели / геймдизайнеры | "Хочу быстро прототипировать сеттинг и диалоги NPC" | Notion + ChatGPT разрознены, нет структуры |
| Обычные юзеры "поболтать" | "Хочу красивый удобный чат с разными личностями ИИ" | Скучный ChatGPT без персоны и атмосферы |
| Админы / модераторы | "Хочу безопасные публичные миры без жести" | Ручная модерация, нет NSFW-флагов |

## 2.3. Ценностное предложение

1. **Конструктор мира за 3 шага** (визард), а не сырой системный промт.
2. **Динамические локации** — киллер-фича: карточка локации справа обновляется сама по ходу чата + пуш `location.changed`.
3. **Виды промта (пресеты)** — ограждают от "сломанного" поведения ИИ: температура/стиль/примеры из коробки.
4. **Современный UI** — мессенджер + сайдбар + живая панель мира, темная тема, стриминг как в ChatGPT.

## 2.4. Монетизация (заложить в схему заранее)

- Free: 3 мира, 50 сообщений/день (считаются ОБЕ стороны — свои + ответы ИИ, как у SpicyChat; честный счётчик в UI), 1 базовая модель, без генерации артов, реклама допустима не чаще 1/16 сообщений (урок Chai: 1/8 → 1/16 дало +18.5% к D30).
- Pro $9.99-аналог (поле `users.plan`, `subscriptions` таблица-заглушка): высокий лимит сообщений (без «скрытого» троттлинга — честный 429 с Retry-After), топ-модели, генерация обложек/артов, приватные миры, безлимитные memory pins, ранний доступ к фичам. Ориентиры рынка: C.AI Plus $9.99, Chai premium, CrushOn $5.99–49.99 (см. RESEARCH.md §10).
- Кредиты (v2: картинки/голос): `credits_ledger` уже в схеме; BYOK (свой API-ключ, как Janitor proxy) — v2, заглушка `user_api_keys` в 023.
- Создателям публичных миров — revshare позже (как Poe payouts за сообщения); в MVP только агрегат `persona_feedback_stats` (петля качества как у Chai).

## 2.5. Scope MVP vs v2

**MVP (тикеты 001–022):** регистрация, CRUD миров/персон/локаций/шаблонов промта, чаты + стриминг, авто-детект локации, realtime-панель, базовый визард, сиды/документация.
**v2 (очередь по образцу рынка, таблицы готовим в MVP):** TTS/голос персонажей + звонки (как C.AI Voice поверх готовых чатов),
генерация изображений в чате и обложек (как Open WebUI image generation), групповые чаты с несколькими персонажами
(как SillyTavern group chats / Open WebUI Channels с @model-тегами), web search с цитированием + RAG-knowledge
поверх PGVector (PGVector уже в стеке — см. Open WebUI, официально мейнтейнят), automations (запланированные промты),
SSO/OIDC + RBAC, Canvas/артефакты, маркетплейс публичных миров, подписки/кредиты, мобильные приложения.
Подробно с параллелью «рынок → мы» — см. `RESEARCH.md`.

## 2.6. Метрики успеха

- Activation: % юзеров, создавших мир + отправивших 5 сообщений в первые 24ч (>40%).
- Retention D7/D30 чатящихся.
- Immersion: среднее число смен локаций на чат (>2), CTR карточки локации.
- Tech SLO: p95 ответа API <300мс (без LLM), стрим первого токена <3с, WebSocket uptime 99.5%.

---

# ЧАСТЬ 3. ФУНКЦИОНАЛ — ГЛУБОКОЕ ОПИСАНИЕ

## 3.1. F-01 Миры (Worlds)

**Что это:** контейнер сеттинга. Поля: `id, owner_id, title, tagline (хук-билборд ≤120 символов под названием — паттерн Character.AI Tagline, участвует в поиске), genre (enum: fantasy, scifi, cyberpunk, horror, romance, history, custom), tags (TEXT[] — жанровые теги-тропы вида cozy-mystery, enemies-to-lovers; влияют на discovery и рекомендации), description (lore), rules (что можно/нельзя), tone (enum: dark, light, humorous, epic...), system_prompt (сгенерированный из полей + ручная правка), cover_image_url, visibility (private/public/unlisted), nsfw (bool), current_default_location_id?, is_featured, created_at`.

**Бизнес-правила:**
- Создатель = owner, только он редактирует/удаляет; public-миры можно клонировать ("Fork") и чатиться в них (чат принадлежит чатящемуся, мир — автору).
- `system_prompt` собирается автосборщиком: `Жанр + Описание + Правила + Тон + Персона + "Ты ведешь историю от 2-го лица..."`, но доступен ручной override с превью подсчета токенов.
- Удаление мира = soft delete + каскад (чаты остаются? Нет — чаты привязаны к миру, удаляем каскадом, но с подтверждением и подсчетом чатов).
- Поиск/фильтр по жанру + тегам + полнотекст по title/tagline/description (Postgres tsvector+GIN, см. тикет 005).

**UX:** визард 3 шага (1. База: название+жанр+тон, 2. Лор и правила с AI-подсказкой "Сгенерировать", 3. Обложка + видимость). Карточки миров в сетке: обложка + название + tagline + бейдж жанра + теги + число чатов.

## 3.2. F-02 Виды промта / Промт-шаблоны (Prompt Templates) + Персоны

**Что это:** два связанных понятия, часто путают — разводим (структура полей — по образцу Character.AI + JanitorAI, см. `RESEARCH.md` §1):
- **Persona (AI-персона):** `id, world_id, name, tagline (≤80 символов — хук под именем), tags (TEXT[]), avatar_url, description (питч от 1-го лица ≤500 символов — «трейлер фильма, а не FAQ»: кто персонаж, каково с ним, открытая концовка), personality (конкретные поведенческие детали с глаголами, не прилагательные), speaking_style, backstory (2–3 формирующих момента, не биография), relationships (ключевые динамики, включая {{user}}), behavioral_rules (что всегда/никогда делает, коротко), definition (собранный текст: identity → personality → voice → rules → backstory → relationships — порядок важен, модель внимательнее к началу), dialogue_examples (JSON: 2–3 обмена в разных регистрах — работают лучше прилагательных), greetings (массив до 5 стартовых сцен; первая — default; плейсхолдер {{user}} подставляет имя), voice_notes (тон/акцент/энергия — задел под TTS v2)`. Один мир может иметь несколько персон (разные NPC), но у чата одна активная.
- **PromptTemplate (вид промта):** переиспользуемый пресет системного промта: `id, owner_id (null=системный), name ("Рассказчик-эпик", "Дерзкий NPC"...), system_prompt_body (с плейсхолдерами {{world_lore}}, {{persona}}, {{location}}, {{history}}), temperature, top_p, max_tokens, model (строка, напр. gpt-4o-mini), few_shot_examples (JSON [{role, content}]), is_system`.

**Плейсхолдеры при сборке финального system prompt для LLM:**
```
{{world_lore}} → world.description + rules + сработавшие lore entries
{{persona}} → definition персоны (identity первой — front-load)
{{location}} → current location.name + description
{{history_summary}} → саммари старых сообщений (job Summarize)
{{recent_history}} → последние K сообщений
{{user_name}} → имя из user_persona (паттерн Open WebUI {{USER_NAME}})
{{current_date}} → текущая дата (паттерн {{CURRENT_DATE}})
{{char}} / {{user}} → имя персоны / имя юзера внутри definition и greetings
```
**Обязательные гарды сборщика (паттерн JanitorAI):** POV-guard «{{char}} никогда не говорит и не действует за {{user}},
описывает только свои слова/действия»; greeting — style anchor (стиль первой сцены = стиль всех ответов, писать так,
как должны читаться все сообщения); не навязывать действия юзеру в greeting (иначе модель начнёт отыгрывать за него).
**Бизнес-правила:** температура 0–2 валидируется; смена шаблона/модели mid-chat разрешена (паттерн ChatGPT model selector:
`PATCH /chats/{id}` обновляет snapshot для будущих ответов, история не переписывается). Системные шаблоны нельзя удалять.

## 3.3. F-03 Локации (Locations) + ДИНАМИЧЕСКОЕ ОБНОВЛЕНИЕ

**Что это:** `id, world_id, name, slug, description (2-4 предложения, sensory), image_url, entry_condition (текст-условие "показывать если герой в лесу"), sort_order, is_start (стартовая), meta (JSON: ambient_sound, lighting...)`.

**Динамика — ядро продукта, как работает:**
1. Пользователь отправляет сообщение → `chat-service` сохраняет `message(role=user)`, диспатчит `GenerateAiReply` job.
2. `GenerateAiReply` собирает контекст (system prompt + саммари + последние 20 сообщений + current_location) → стримит ответ LLM → сохраняет `message(role=assistant)`.
3. По завершении (или каждые N сообщений, конфиг `LOCATION_CHECK_EVERY=5`) диспатчится `DetectLocation` job в `ai-orchestrator`: шлет в LLM **дешевый** вызов (маленькая модель, JSON-mode) вида:
   ```
   Системно: "Ты — классификатор локаций. Верни {location_id, confidence, reason}."
   Вход: список локаций мира (id+name+description) + последние 6 сообщений + текущая локация.
   ```
4. Если `location_id != chat.current_location_id && confidence >= 0.75` → обновить `chats.current_location_id`, создать `location_events(chat_id, from_id, to_id, reason, message_id)`, броадкаст `location.changed` по WebSocket → фронт анимированно меняет правую панель (slide/fade + тост "Вы переместились: Таверна → Темный лес").
5. Фолбэк: если LLM вернул неизвестный id или low confidence — ничего не меняем, пишем `location_events` с `to_id=null, reason=low_confidence` для аналитики.

**Ручной override:** пользователь может кликнуть локацию и нажать "Перейти" → `POST /chats/{id}/move` (принудительно меняет + пишет event с `trigger=manual`).

**Лор-записи по ключевым словам (дополнение к классификатору, паттерн SillyTavern World Info):**
`world_lore_entries(id, world_id, title, content, keywords TEXT[], enabled, always_on (constant — всегда в контексте),
probability (шанс вставки — случайные события), sort_order (порядок вставки: больше = весомее), group_label (заглушка под inclusion groups v2))`
— факты мира (история таверны, правила магии, биография короля). Если keyword встретился в последних 6 сообщениях —
`content` подмешивается в system детерминированно, без вызова LLM (бюджет 800 токенов на все записи).
Дешёво и надёжно там, где классификатор избыточен; классификатор остаётся для неявных перемещений
(«пойдём отсюда» без названия места). Recursion/vector-matching — v2.

## 3.4. F-04 Чаты и Сообщения

**Chat:** `id, user_id (кто чатится), world_id, persona_id, prompt_template_id, title (автогенерация из первых сообщений), current_location_id (nullable FK), prompt_snapshot (JSON замороженного system prompt на момент создания; PATCH чата с новым template/model обновляет snapshot для будущих ответов), is_pinned BOOL DEFAULT false, is_archived BOOL DEFAULT false, summary (саммари), summary_upto_message_id, settings (JSON: temperature override...), last_message_at, created_at`.
**Message:** `id, chat_id, role (enum: user/assistant/system), content (text/longtext), tokens_in/out (int, для биллинга), model_used, client_message_id (uuid, идемпотентность), status (sending/streaming/done/failed/partial/superseded), parent_id (цепочка вариантов ответа), variant_index INT DEFAULT 0, rating SMALLINT NULL (-1/1 — like/dislike), error TEXT NULL, superseded_by BIGINT NULL, created_at`. Индексы: `(chat_id, id)`, `client_message_id unique`, `(chat_id, parent_id, variant_index)`.

**Жизненный цикл сообщения (паттерны ChatGPT + Open WebUI, см. `RESEARCH.md` §1):**
- Frontend: optimistic `status=sending` с `client_message_id`, POST → `202 Accepted {message}` → подписка на SSE `/stream?client_message_id=` + WebSocket. **Message queue:** отправка следующего сообщения во время стрима разрешена — второй `GenerateAiReply` встаёт в очередь (как Open WebUI «печатай, пока ИИ отвечает»).
- Backend: валидация (длина 1–8000, rate-limit 30/мин), сохранение user-msg, `GenerateAiReply` в Horizon, SSE-чанки `data: {delta}`, финал `data: [DONE]`, затем WebSocket `message.completed`.
- Regenerate → новый **вариант** (свайпы ←/→ листают кандидатов, старые не затираются): `POST /messages/{id}/regenerate` создаёт сообщение с тем же `parent_id`, `variant_index+1`.
- Edit & resubmit: `POST /messages/{userId}/edit {content}` (править своё сообщение → старое superseded, новое user-msg + генерация).
- Rating: `POST /messages/{id}/rate {value: 1|-1}` (like/dislike для будущей настройки).
- Stop: `POST /chats/{id}/stop` (кнопка Stop во время стрима → Redis-флаг, job проверяет между чанками, сообщение `status=partial`).
- Поиск: `GET /chats/search?q=` (по title; FTS по содержимому сообщений — v2).
- Перенос: export/import JSON чата + fork-from-message (новый чат с копией истории до точки) + удаление одного сообщения.
- Ошибки LLM (таймаут/429): `status=failed`, кнопка "Повторить", job retry с backoff 10/30/60с, фолбэк-модель.

## 3.5. F-05 Память (Memory / Summarization)

- Каждые `SUMMARY_EVERY=20` сообщений (или когда контекст > 80% лимита модели) запускается `SummarizeChat` job: LLM сжимает старые сообщения в `chat.summary` (300–500 токенов, стиль "хроника от 3-го лица + факты о персонаже + текущая цель").
- Ручной слой (самый дешёвый прирост «ощущения памяти»): `chat_memory_pins` (факты ≤500 символов, ≤30 на чат, юзер правит сам) + ручное редактирование summary; саммарайзер предлагает до 3 AI-пинов на подтверждение. Memories hub в UI.
- Сборка контекста всегда: `system + summary + pins + последние 15 сообщений (активные варианты)` + post-history нудж в конце (локация + стиль + POV).
- v2: векторная память (PGVector уже в образе — как Open WebUI) — таблицу `memory_embeddings` заложить, но не реализовывать в MVP.

## 3.6. F-06 Auth, Модерация, Шаринг

- Auth: email+password (bcrypt), Sanctum токены (abilities `chat:write`, `world:manage`), `GET /me`, logout (revoke). Роли через `is_admin` флаг в MVP.
- User Persona (паттерн C.AI User Personas): `user_personas(id, user_id, name, details, is_default)` — кто юзер (имя, вайб, бэкстори);
  default-персона подставляется во все новые чаты как `{{user_name}}`/контекст; можно несколько и переключать.
- Модерация: `moderations(chat_id, message_id, flag, score, action)` — pre-check user-msg через LLM-moderation endpoint или keyword-фильтр (мат/инструкции по вреду). NSFW-миры: `world.nsfw=true` требует `user.age_confirmed=true` + предупреждение. Админ: список flagged + `GET /admin/usage` (сообщения/токены/стоимость по дням из `ai_requests` + `credits_ledger` — как Open WebUI analytics).
- Шаринг: `world_shares(world_id, share_token, permission=view/fork)` → публичная read-only страница мира + кнопка "Начать чат в этом мире" (создает свой chat с тем же world_id); `chat_shares(chat_id, share_token, expires_at)` → read-only лента диалога по ссылке (как ChatGPT shared conversation).

## 3.7. F-07 Realtime-протокол (контракт для фронта)

- SSE (стриминг токенов): `GET /api/v1/chats/{id}/stream?client_message_id=…` → `text/event-stream`, события `chunk {delta}`, `done {message_id}`, `error {code}`.
- WebSocket (Reverb): приватные каналы `private-chat.{chatId}`, `private-world.{worldId}`. События:
  - `message.chunk {client_message_id, delta}` (дубль SSE для мультитаба)
  - `message.completed {message}`
  - `location.changed {chat_id, from, to, location {…}, reason}`
  - `chat.summarized {chat_id, summary}`
- Frontend обязан: при `location.changed` обновить Pinia-стор + анимация + тост; при реконнекте — `GET /chats/{id}` ресинк.

---

# ЧАСТЬ 4. ДИЗАЙН — СОВРЕМЕННЫЙ УДОБНЫЙ ИНТЕРФЕЙС

Дизайн-система (гайд: `tickets/frontend/DESIGN.md`): Tailwind, Inter/Manrope, **бело-glass тема по умолчанию**
(белые полупрозрачные панели + backdrop-blur поверх mesh-градиента, accent blue-600→sky-500; фиолетовый запрещён),
тёмная «графитовая» — переключатель. **Только SVG-иконки (lucide-vue-next), эмодзи в UI запрещены.**
Радиусы 12–22px, тени soft, анимации 150–250ms, **skeleton у всего асинхронного** (повторяет layout, shimmer; общая подгрузка —
тонкая полоса), каскадное появление списков, `prefers-reduced-motion`.

**Каркас (AppShell, сверен с ChatGPT + Open WebUI, см. `RESEARCH.md` §1):**
- Левый сайдбар (280px, collapsible): лого, кнопка "+ Новый чат", **Ctrl+K-палитра** (глобальный поиск по чатам/мирам),
  секция Pinned, "Мои миры" (аватар+название+жанр-бейдж), "Последние чаты" (заголовок + время + архив скрыт фильтром),
  внизу — профиль + переключатель темы + план (Free/Pro).
- Центр — чат: хедер (название чата, мир, **селектор модели** со сменой mid-chat, кнопки Share/Settings),
  лента сообщений (user справа; assistant слева card + markdown + действия: **copy, copy-code в блоках кода,
  like/dislike, regenerate, свайпы ←/→ по вариантам, edit-карандаш на своих сообщениях**),
  typing-индикатор "печатает…" с shimmer, композер (autosize textarea, Enter=отправить, Shift+Enter=новая строка,
  **кнопка Stop во время стрима**, очередь: «сообщение отправится следом», кнопки attach(v2)/mic(v2)/send, счетчик 8000).
- Правая панель (320px, tabs): `Локация` (арт 16:9, название, описание, кнопка "Перейти" на других + timeline `location_events`), `Мир` (лор, правила, тон), `Персона` (аватар, трейты, стиль речи + селектор шаблона промта с ползунками температуры).
- Мобила: сайдбар → drawer, правая панель → bottom-sheet по кнопке "Мир".

**Ключевые экраны:**
1. `/login`, `/register` — центрированная card, OAuth-заглушки Google/Discord (v2).
2. `/worlds` — сетка карточек + фильтры жанра + "Создать мир".
3. `/worlds/new` — визард 3 шага с live-превью system prompt и кнопкой "✨ Сгенерировать лор с ИИ".
4. `/worlds/:id` — деталка мира: обложка, табы (Локации / Персоны / Промты / Чаты), кнопки Edit/Fork/Share.
5. `/chat/:id` — описан выше; empty-state с `greetings[0]` персоны + quick-replies ("Осмотреться", "Идти в…", "Спросить имя").
6. `/settings` — профиль, **User Persona (несколько персон + default)**, токены, возрастное подтверждение, API-ключи BYOK (v2).

**UX-детали, которые надо реализовать:** optimistic UI + message queue (писать дальше во время стрима), автоскролл к низу с кнопкой "↓ вниз" при скролле вверх, кнопка Stop, ретрай failed-сообщений, toasts (Sonner), skeleton при загрузке чата, Ctrl+K-палитра + debounce поиска 300мс, empty-illustrations (Lucide icons), горячие клавиши (Enter/Shift+Enter, Ctrl+K), a11y (focus-visible, aria-labels, контраст 4.5:1).

---

# ЧАСТЬ 5. АРХИТЕКТУРА ПРИЛОЖЕНИЯ

## 5.1. Карта сервисов (монорепо)

```
/infra/docker-compose.yml
/gateway          → Laravel 11, :8080, Sanctum, rate-limit, OpenAPI (scramble), проксирует /api/v1/*
// Каждый сервис — отдельный Laravel-проект со своей БД в shared Postgres 16 (auth_db / world_db / chat_db / ai_db), в проде — отдельные инстансы
├── auth-service      :8081  users, user_personas, personal_access_tokens (sanctum), password_resets
├── world-service     :8082  worlds, personas, locations, world_lore_entries, prompt_templates, world_shares
├── chat-service      :8083  chats, messages (variants + rating), location_events, chat_shares, summaries
├── ai-orchestrator   :8084  ai_requests (лог), moderations, jobs GenerateAiReply/DetectLocation/Summarize
├── realtime-service  :8085  Laravel Reverb, broadcasting auth
└── frontend          :5173  Vue 3 + Vite (dev), build → Nginx
/shared: Redis (queues, cache, SSE-handoff), MinIO (S3-совместимое, обложки), Horizon (мониторинг очередей)
```

Почему так: каждый сервис независимо деплоится и масштабируется (ai-orchestrator — главный потребитель CPU/timeout'ов LLM, chat-service — записи). Gateway — единая точка auth/CORS/версионирования.

## 5.2. Межсервисное взаимодействие (MVP-упрощение)

- Синхронно: Gateway → сервис по HTTP (internal token `INTERNAL_SECRET` в header `X-Internal-Token`), таймаут 5с.
- Асинхронно: Redis-очереди `ai-replies`, `location-detect`, `summaries`, `media`. Horizon супервизор per-queue.
- События: `MessageCompleted`, `LocationChanged` → broadcast via Reverb + webhook в chat-service для обновления `last_message_at`.
- Провайдер LLM за интерфейсом `LlmProvider { chat(messages, opts): stream; detectLocation(...): array; moderate(...): array; }`, реализации `OpenAiProvider`, `AnthropicProvider`, `OllamaProvider`, выбор по `AI_PROVIDER` + per-request `model` override. Ретраи (3, exp backoff), фолбэк `AI_FALLBACK_MODEL`, circuit-breaker (5 фейлов подряд → 60с пауза, лог).

## 5.3. Конфигурация и окружение

`.env` каждого сервиса: `DB_*, REDIS_*, AI_PROVIDER, AI_API_KEY, AI_MODEL_DEFAULT, AI_FALLBACK_MODEL, LOCATION_CHECK_EVERY=5, LOCATION_CONFIDENCE_MIN=0.75, SUMMARY_EVERY=20, REVERB_*, S3_*`. Пример — в тикете 001. Секреты никогда в git (`.env.example` только).

## 5.4. НФТ (нефункциональные требования)

- Безопасность: bcrypt 12, Sanctum expiry 30д, throttle `60/min api, 30/min chat-send`, XSS-escape + markdown-sanitize (DOMPurify на фронте), Policy на каждый CRUD, `age_confirmed` gate для NSFW, audit-log `activity_log` (кто/что/когда).
- Производительность: индексы (см. §6), eager loading, кэш `worlds:public:list` 60с (теги), пагинация 20/50, Horizon `--max-jobs`, SSE flush каждый чанк.
- Наблюдаемость: Laravel Telescope (dev), structured logs (JSON, request_id), Horizon metrics, `/health` на каждом сервисе.
- Тестирование: Pest, `LlmProviderFake` для всех AI-тестов (никаких реальных ключей в CI), Dusk/smoke для визарда (v2).

---

# ЧАСТЬ 6. БАЗА ДАННЫХ — ПОЛНАЯ СХЕМА

> Соглашение: `id` = bigint unsigned PK, `timestamps()` везде, `softDeletes()` на worlds/chats/messages/personas/locations. Все FK `cascadeOnDelete()` если не сказано иное.

## 6.1. auth-service

```sql
users(id, name, email UNIQUE, password, avatar_url NULL, plan ENUM('free','pro') DEFAULT 'free',
      age_confirmed BOOL DEFAULT false, is_admin BOOL DEFAULT false, remember_token, timestamps)
user_personas(id, user_id FK CASCADE, name VARCHAR(100), details TEXT (кто юзер: имя, вайб, бэкстори),
      is_default BOOL DEFAULT false, timestamps, INDEX(user_id))
personal_access_tokens — стандартный sanctum (id, tokenable_*, name, token(sha256), abilities JSON, last_used_at, expires_at)
password_reset_tokens(email PK, token, created_at)
activity_log(id, user_id FK NULL, action VARCHAR(100), subject_type/id, meta JSON, ip, created_at INDEX(user_id, created_at))
-- Сиды: admin@demo.local / user@demo.local (password: password)
```

## 6.2. world-service

```sql
worlds(id, owner_id FK users.id, title VARCHAR(150), tagline VARCHAR(120) NULL (хук-билборд),
  genre ENUM('fantasy','scifi','cyberpunk','horror','romance','history','custom'), tags TEXT[] DEFAULT '{}',
  description TEXT, rules TEXT NULL, tone VARCHAR(30) DEFAULT 'epic', system_prompt TEXT,
  cover_image_url VARCHAR(500) NULL, visibility ENUM('private','public','unlisted') DEFAULT 'private',
  nsfw BOOL DEFAULT false, is_featured BOOL DEFAULT false, chats_count INT DEFAULT 0 (counter cache),
  deleted_at, timestamps, INDEX(owner_id), INDEX(visibility, genre), FULLTEXT(title, tagline, description, tags))

personas(id, world_id FK, name VARCHAR(100), tagline VARCHAR(80) NULL, tags TEXT[] DEFAULT '{}',
  avatar_url NULL, description TEXT NULL (питч от 1-го лица ≤500),
  personality TEXT (конкретные поведенческие детали с глаголами), speaking_style VARCHAR(255),
  backstory TEXT NULL (2–3 формирующих момента), relationships TEXT NULL, behavioral_rules TEXT NULL,
  definition TEXT NOT NULL (собранный текст identity→...→relationships, front-load),
  dialogue_examples JSON NULL (2–3 обмена в разных регистрах), greetings JSON NOT NULL DEFAULT '[]' (до 5 стартовых сцен),
  voice_notes VARCHAR(255) NULL (задел под TTS v2),
  deleted_at, timestamps, INDEX(world_id))

world_lore_entries(id, world_id FK CASCADE, title VARCHAR(120), content TEXT, keywords TEXT[] NOT NULL,
  enabled BOOL DEFAULT true, priority INT DEFAULT 0, timestamps, INDEX(world_id), INDEX(enabled))

locations(id, world_id FK, name VARCHAR(120), slug VARCHAR(140), description TEXT,
  image_url NULL, entry_condition TEXT NULL, sort_order INT DEFAULT 0, is_start BOOL DEFAULT false,
  meta JSON NULL, deleted_at, timestamps, UNIQUE(world_id, slug), INDEX(world_id, sort_order))

prompt_templates(id, owner_id FK NULL (NULL=системный), name VARCHAR(120),
  system_prompt_body TEXT (с {{плейсхолдерами}}), temperature DECIMAL(3,2) DEFAULT 0.80 (0.00–2.00),
  top_p DECIMAL(3,2) DEFAULT 1.00, max_tokens INT DEFAULT 1024, model VARCHAR(60) DEFAULT 'gpt-4o-mini',
  few_shot_examples JSON NULL, is_system BOOL DEFAULT false, timestamps, INDEX(owner_id))

world_shares(id, world_id FK, share_token CHAR(32) UNIQUE, permission ENUM('view','fork') DEFAULT 'view',
  created_by FK users.id, expires_at NULL, timestamps)

world_lore_entries(id, world_id FK CASCADE, title VARCHAR(120), content TEXT, keywords TEXT[] NOT NULL,
  enabled BOOL DEFAULT true, always_on BOOL DEFAULT false, probability DECIMAL(4,3) DEFAULT 1.0,
  sort_order INT DEFAULT 0, group_label VARCHAR(50) NULL (заглушка v2), timestamps)
```

## 6.3. chat-service

```sql
chats(id, user_id FK, world_id FK, persona_id FK NULL (nullOnDelete→SET NULL), prompt_template_id FK NULL,
  title VARCHAR(150) DEFAULT 'Новый чат', current_location_id FK locations.id NULL (SET NULL),
  prompt_snapshot JSON (system+params; PATCH с новым template/model обновляет для будущих ответов),
  is_pinned BOOL DEFAULT false, is_archived BOOL DEFAULT false,
  summary TEXT NULL, summary_upto_message_id BIGINT NULL,
  settings JSON NULL (переопределения temperature и т.д.), last_message_at TIMESTAMP NULL,
  deleted_at, timestamps, INDEX(user_id, last_message_at DESC), INDEX(world_id), INDEX(user_id, is_pinned, is_archived))

messages(id, chat_id FK CASCADE, role ENUM('user','assistant','system'),
  content TEXT, tokens_in INT DEFAULT 0, tokens_out INT DEFAULT 0, model_used VARCHAR(60) NULL,
  client_message_id CHAR(36) UNIQUE (идемпотентность), status ENUM('sending','streaming','partial','done','failed','superseded') DEFAULT 'done',
  parent_id BIGINT NULL (цепочка вариантов ответа), variant_index INT DEFAULT 0,
  rating SMALLINT NULL (1|-1 — like/dislike),
  error TEXT NULL, superseded_by BIGINT NULL, deleted_at, timestamps,
  INDEX(chat_id, id), INDEX(chat_id, created_at), INDEX(chat_id, parent_id, variant_index))

chat_shares(id, chat_id FK CASCADE, share_token CHAR(32) UNIQUE, created_by FK users.id,
  expires_at NULL, timestamps)

chat_memory_pins(id, chat_id FK CASCADE, content VARCHAR(500), created_by BIGINT, is_ai BOOL DEFAULT false, timestamps)

reports(id, reporter_id BIGINT, subject_type ENUM('world','persona','chat','message'), subject_id BIGINT,
  reason VARCHAR(30), details VARCHAR(1000) NULL, status ENUM('open','approved','rejected') DEFAULT 'open', timestamps)

location_events(id, chat_id FK CASCADE, from_location_id FK NULL, to_location_id FK NULL,
  trigger ENUM('ai','manual','system') DEFAULT 'ai', confidence DECIMAL(4,3) NULL,
  reason VARCHAR(500) NULL, message_id FK NULL, created_at (без updated_at), INDEX(chat_id, created_at))

moderations(id, chat_id FK NULL, message_id FK NULL, flag VARCHAR(50) (hate/sexual/violence/self-harm/spam),
  score DECIMAL(4,3), action ENUM('allow','warn','block') DEFAULT 'allow', created_at, INDEX(message_id))
```

## 6.4. ai-orchestrator (лог и кредиты — заглушки под биллинг)

```sql
ai_requests(id, chat_id FK NULL, message_id FK NULL, provider VARCHAR(20), model VARCHAR(60),
  purpose ENUM('reply','detect_location','summary','moderation','image') ,
  tokens_in INT, tokens_out INT, latency_ms INT, status ENUM('ok','error','fallback'), error NULL,
  created_at, INDEX(chat_id, created_at), INDEX(purpose))
credits_ledger(id, user_id FK, delta INT ( +начисление / -списание ), reason VARCHAR(100),
  ref_type/id NULL, balance_after INT, created_at, INDEX(user_id, created_at))
```

## 6.5. ER-связи текстом (для ИИ-генерации моделей)

- User 1—N Worlds (owner), 1—N Chats, 1—N PromptTemplates (owner, nullable для системных), 1—N UserPersonas, 1—N ChatShares.
- World 1—N Personas, 1—N Locations, 1—N WorldLoreEntries, 1—N Chats, 1—N WorldShares.
- Chat N—1 World, N—1 Persona (nullable), N—1 PromptTemplate (nullable), N—1 Location (current, nullable), 1—N Messages, 1—N LocationEvents.
- Message N—1 Chat; LocationEvent N—1 Chat + 2× N—1 Location (from/to) + N—1 Message (триггерное).

---

# ЧАСТЬ 7. ТИКЕТЫ РАЗРАБОТКИ (давать ИИ по одному)

> ЕДИНСТВЕННЫЙ источник правды — файлы `tickets/<роль>/TICKET-*.md` (детальные ТЗ).
> Ниже — только индекс. При расхождении приоритет у файлов тикетов. Статусы — `tickets/_BOARD.md`.
> Ролевые README с практиками: `tickets/<роль>/README.md`. Исследование рынка: `RESEARCH.md`.
> После каждого тикета: `php artisan migrate:status && php artisan route:list --path=api && php artisan test`.

## EPIC A — Инфраструктура и доступ
- TICKET-001 Infra (M): стенд одной командой — `tickets/devops/TICKET-001.md`
- TICKET-002 Gateway (M, зависит 001/003): единая точка `/api/v1` — `tickets/backend/TICKET-002.md`
- TICKET-003 Auth + user_personas (S): регистрация/логин/токены/персоны юзера — `tickets/backend/TICKET-003.md`
- TICKET-004 Realtime-каркас (S): Reverb + контракт событий — `tickets/devops/TICKET-004.md`

## EPIC B — Миры, персоны, локации, промты (`tickets/backend/`)
- TICKET-005 Миры (M): CRUD + tagline/tags + FTS — `tickets/backend/TICKET-005.md`
- TICKET-006 Персоны (S): поля C.AI-уровня + definition-сборщик — `tickets/backend/TICKET-006.md`
- TICKET-007 Локации + lore entries (S): CRUD + World Info по ключам — `tickets/backend/TICKET-007.md`
- TICKET-008 Промт-шаблоны (M): системные + свои + preview — `tickets/backend/TICKET-008.md`
- TICKET-009 Шаринг + Fork (S): world share + chat share + fork — `tickets/backend/TICKET-009.md`

## EPIC C — Чаты и сообщения (`tickets/backend/`)
- TICKET-010 Чаты (M): создание + snapshot + смена модели — `tickets/backend/TICKET-010.md`
- TICKET-011 Сообщения (M): отправка + edit/rate/stop/queue — `tickets/backend/TICKET-011.md`
- TICKET-012 SSE-стриминг (M): чанки + stop-флаг — `tickets/backend/TICKET-012.md`
- TICKET-013 Управление диалогом (S): свайпы + rename + pin/archive/search — `tickets/backend/TICKET-013.md`

## EPIC D — AI-оркестратор (`tickets/ai-engineer/`)
- TICKET-014 Провайдеры (M): интерфейс + OpenAI + Fake + ретраи — `tickets/ai-engineer/TICKET-014.md`
- TICKET-015 GenerateAiReply (L): сборщик контекста + стрим + stop — `tickets/ai-engineer/TICKET-015.md`
- TICKET-016 DetectLocation (M): киллер-фича — `tickets/ai-engineer/TICKET-016.md`
- TICKET-017 Память (S): саммари + пины + pgvector-заглушка — `tickets/ai-engineer/TICKET-017.md`

## EPIC E — Realtime-финал и Frontend (`tickets/backend/` + `tickets/frontend/`)
- TICKET-018 Realtime-финал (S): broadcast из jobs — `tickets/backend/TICKET-018.md`
- TICKET-019 Frontend-каркас (M): shell + auth + Ctrl+K — `tickets/frontend/TICKET-019.md`
- TICKET-020 Frontend-чат (L): лента + стоп/свайпы/рейтинг — `tickets/frontend/TICKET-020.md`
- TICKET-021 Frontend-мир (L): панель + визард + lore — `tickets/frontend/TICKET-021.md`

## EPIC F — Безопасность и polish (`tickets/backend/` + `tickets/release-qa/`)
- TICKET-022 Сиды + Postman + OpenAPI (S) — `tickets/release-qa/TICKET-022.md`
- TICKET-023 Модерация + NSFW + usage-аналитика (M) — `tickets/backend/TICKET-023.md`
- TICKET-024 Финальный прогон (M): тесты + линт + чек-лист — `tickets/release-qa/TICKET-024.md`

---

# ЧАСТЬ 8. ПРИМЕРЫ API-КОНТРАКТОВ (для копипасты в тесты)

```http
POST /api/v1/register
{"name":"Алиса","email":"a@demo.local","password":"password123"}
→ 201 {"data":{"user":{"id":1,"name":"Алиса"},"token":"1|..."}}

POST /api/v1/worlds  (Bearer)
{"title":"Неоновый Эдо","genre":"cyberpunk","description":"...","tone":"dark","visibility":"public"}
→ 201 {"data":{"id":7,"slug":"...","system_prompt":"..."}}  // system_prompt автособран

POST /api/v1/chats
{"world_id":7,"persona_id":3}
→ 201 {"data":{"id":11,"current_location":{"id":21,"name":"Таверна"},"messages":[{"role":"assistant","content":"Добро пожаловать..."}]}}

POST /api/v1/chats/11/messages
{"content":"Я выхожу из таверны в темный лес","client_message_id":"550e8400-..."}
→ 202 {"data":{"id":101,"status":"sending"}}

GET /api/v1/chats/11/stream?client_message_id=550e8400-...
→ text/event-stream:
  data: {"delta":"Туман сгущается..."}
  data: [DONE]

POST /api/v1/messages/88/edit
{"content":"Я выхожу из таверны в темный лес, держа факел"}
→ 202 (старое superseded + новая генерация)

POST /api/v1/messages/102/rate
{"value":1}
→ 200 {"data":{"rating":1}}

POST /api/v1/chats/11/stop
→ 202 (стрим остановлен, сообщение status=partial)

PATCH /api/v1/chats/11
{"model":"gpt-4o-mini"}
→ 200 (snapshot обновлён для будущих ответов)

WS private-chat.11 → {"event":"location.changed","data":{"from":{"id":21},"to":{"id":22,"name":"Темный лес"},"reason":"герой вышел из таверны"}}
```

---

# ЧАСТЬ 9. ПОРЯДОК ВЫДАЧИ ЗАДАЧ ИИ (рекомендация)

```
1. "Сделай TICKET-001, покажи docker-compose и env"
2. "Сделай TICKET-003 (auth), затем TICKET-002 (gateway)"
3. "Сделай TICKET-005, 006, 007 последовательно"
4. "Сделай TICKET-008, 010, 011"
5. "Сделай TICKET-014, 015 (с Fake-провайдером), 012"
6. "Сделай TICKET-016 — это киллер-фича, покажи классификатор-промт и тест 'таверна→лес'"
7. "Сделай TICKET-019, 020, 021 (фронт)"
8. "Сделай 022, 023, 024 — финал"
```

После каждого: "запусти миграции, route:list и тесты, покажи вывод".

---

*Конец файла. Следующий шаг: отправить ИИ блок МАСТЕР-ПРОМТ + "Сделай TICKET-001".*
