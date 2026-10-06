# BOARD — Статусы тикетов (единственный источник правды о прогрессе)

> ИИ обязан обновлять этот файл при старте и финише каждого тикета (см. `AI_WORKFLOW.md` §6).
> Легенда: `[ ]` TODO · `[~]` IN_PROGRESS · `[x]` DONE · `[!]` BLOCKED.
> Тикеты разложены по папкам ролей. В каждой папке — `README.md` (практики, скиллы, референсы, проверки) — прочитать перед тикетом.

## Sprint 0 — Инфра и доступ → `tickets/devops/`
- [x] TICKET-001 — Infra: монорепо + Postgres + Redis + docker-compose — `tickets/devops/TICKET-001.md` (DONE 2026-10-05)
- [x] TICKET-002 — Gateway: каркас + auth-proxy + throttle + OpenAPI — `tickets/backend/TICKET-002.md` (DONE 2026-10-05, tests 12 passed)
- [x] TICKET-003 — Auth-service: register/login/me/logout — `tickets/backend/TICKET-003.md` (DONE 2026-10-05, tests 23 passed)
- [x] TICKET-004 — Realtime-каркас (Reverb) + контракт событий — `tickets/devops/TICKET-004.md` (DONE 2026-10-05, tests 13 passed)

## Sprint 1 — Мир → `tickets/backend/`
- [x] TICKET-005 — World-service: CRUD миров (Postgres FTS) — `tickets/backend/TICKET-005.md` (DONE 2026-10-05, tests 11 passed)
- [x] TICKET-006 — Personas: CRUD + greeting — `tickets/backend/TICKET-006.md` (DONE 2026-10-05, tests 10 passed)
- [x] TICKET-007 — Locations: CRUD + is_start + reorder — `tickets/backend/TICKET-007.md` (DONE 2026-10-05, tests 18 passed)
- [x] TICKET-008 — PromptTemplates: системные + пользовательские + preview — `tickets/backend/TICKET-008.md` (DONE 2026-10-05, tests 11 passed)
- [x] TICKET-009 — WorldShares + Fork — `tickets/backend/TICKET-009.md` (DONE 2026-10-05, tests 11 passed; chat-share → 010)

## Sprint 2 — Чат и мозг → `tickets/backend/` + `tickets/ai-engineer/`
- [x] TICKET-010 — Chat-service: создание чата + snapshot — `tickets/backend/TICKET-010.md` (DONE 2026-10-05, tests 13)
- [x] TICKET-011 — Messages: отправка + идемпотентность — `tickets/backend/TICKET-011.md` (DONE 2026-10-05, tests 11)
- [x] TICKET-012 — SSE-стриминг ответов — `tickets/backend/TICKET-012.md` (DONE 2026-10-05, tests 4 + gateway 14)
- [x] TICKET-013 — Regenerate + auto-rename — `tickets/backend/TICKET-013.md` (DONE 2026-10-05, tests 9)
- [x] TICKET-014 — LlmProvider-интерфейс + OpenAI + Fake — `tickets/ai-engineer/TICKET-014.md` (DONE 2026-10-05, tests 24)
- [x] TICKET-015 — GenerateAiReply job — `tickets/ai-engineer/TICKET-015.md` (DONE 2026-10-05, tests 10)
- [x] TICKET-016 — DetectLocation job (киллер-фича) — `tickets/ai-engineer/TICKET-016.md` (DONE 2026-10-05, tests 6)
- [x] TICKET-017 — SummarizeChat + память (+pgvector-заглушка) — `tickets/ai-engineer/TICKET-017.md` (DONE 2026-10-05, tests 7)

## Sprint 3 — Realtime-финал и Frontend → `tickets/backend/` + `tickets/frontend/`
- [x] TICKET-018 — Realtime-финал: broadcast из jobs — `tickets/backend/TICKET-018.md` (DONE 2026-10-05, live WS E2E: location.changed)
- [x] TICKET-019 — Frontend-каркас: shell + auth + API-клиент — `tickets/frontend/TICKET-019.md` (DONE 2026-10-05, typecheck/lint/build)
- [x] TICKET-020 — Frontend-чат: лента + стриминг + композер — `tickets/frontend/TICKET-020.md` (DONE 2026-10-05, vitest 2 passed)
- [x] TICKET-021 — Frontend-мир: правая панель + визард + локации — `tickets/frontend/TICKET-021.md` (DONE 2026-10-05, typecheck/lint/build)

## Sprint 4 — Релиз → `tickets/backend/` + `tickets/release-qa/`
- [x] TICKET-022 — Сиды + Postman + OpenAPI-доки — `tickets/release-qa/TICKET-022.md` (DONE 2026-10-05, Postman 52)
- [x] TICKET-023 — Модерация + NSFW-gate + credits-ledger — `tickets/backend/TICKET-023.md` (DONE 2026-10-05, tests 16)
- [x] TICKET-024 — Финальный прогон: тесты + линт + polish — `tickets/release-qa/TICKET-024.md` (DONE 2026-10-05, 243 теста, coverage 90–98%)

## DONE (заполняет ИИ)
- [x] TICKET-001 — Infra (DONE 2026-10-05, 6/6 health 200)
- [x] TICKET-002 — Gateway (DONE 2026-10-05, tests 12 passed)
- [x] TICKET-003 — Auth-service (DONE 2026-10-05, tests 23 passed)
- [x] TICKET-004 — Realtime-каркас (DONE 2026-10-05, tests 13 passed)
- [x] TICKET-005 — Worlds CRUD + FTS (DONE 2026-10-05, tests 11 passed)
- [x] TICKET-006 — Personas (DONE 2026-10-05, tests 10 passed)
- [x] TICKET-007 — Locations + Lore (DONE 2026-10-05, tests 18 passed)
- [x] TICKET-008 — PromptTemplates (DONE 2026-10-05, tests 11 passed)
- [x] TICKET-009 — WorldShares + Fork (DONE 2026-10-05, tests 11 passed)
- [x] TICKET-010 — Chat + snapshot (DONE 2026-10-05, tests 13)
- [x] TICKET-011 — Messages + идемпотентность (DONE 2026-10-05, tests 11)
- [x] TICKET-012 — SSE-стриминг (DONE 2026-10-05, tests 4)
- [x] TICKET-013 — Regenerate + управление диалогом (DONE 2026-10-05, tests 9)
- [x] TICKET-014 — LlmProvider + Fake + ретраи (DONE 2026-10-05, tests 24)
- [x] TICKET-015 — GenerateAiReply + ContextBuilder (DONE 2026-10-05, tests 10)
- [x] TICKET-016 — DetectLocation (DONE 2026-10-05, tests 6)
- [x] TICKET-017 — SummarizeChat + память (DONE 2026-10-05, tests 7)
- [x] TICKET-018 — Realtime-финал (DONE 2026-10-05, WS E2E live)
- [x] TICKET-019 — Frontend-каркас (DONE 2026-10-05, typecheck/lint/build)
- [x] TICKET-020 — Frontend-чат (DONE 2026-10-05, vitest 2)
- [x] TICKET-021 — Frontend-мир (DONE 2026-10-05, wizard+panel+share)
- [x] TICKET-022 — Сиды + Postman (DONE 2026-10-05, идемпотентно)
- [x] TICKET-023 — Модерация/NSFW/жалобы/кредиты (DONE 2026-10-05)
- [x] TICKET-024 — Релиз-приёмка (DONE 2026-10-05, 243 теста)

## Sprint 5 — Провайдеры (LLM registry → backoffice → выбор) → `tickets/ai-engineer/` + `tickets/backend/`
- [x] TICKET-025 — Provider Registry: таблица, драйверы, ping, internal API — `tickets/ai-engineer/TICKET-025.md` (DONE 2026-10-06, ai 43 passed)
- [x] TICKET-026 — Backoffice «AI-провайдеры» (MoonShine) — `tickets/backend/TICKET-026.md` (DONE 2026-10-06, admin 40 passed)
- [x] TICKET-027 — Выбор провайдера + сброс на дефолт — `tickets/backend/TICKET-027.md` (DONE 2026-10-06, chat 83)

## Sprint 6 — Надёжность и память → `tickets/backend/` + `tickets/frontend/` + `tickets/ai-engineer/`
- [x] TICKET-028 — Асинхронные гарантированные операции сообщений — `tickets/backend/TICKET-028.md` (DONE 2026-10-06, chat 88)
- [x] TICKET-029 — UI операций (статусы/ретраи/WS) — `tickets/frontend/TICKET-029.md` (DONE 2026-10-06, vitest 19)
- [x] TICKET-030 — Гибкая стратегия контекста + бюджет — `tickets/ai-engineer/TICKET-030.md` (DONE 2026-10-06, chat 92)

## Sprint 7 — Free/Pro → `tickets/backend/` + `tickets/frontend/`
- [x] TICKET-031 — Матрица прав Free/Pro + enforcement — `tickets/backend/TICKET-031.md` (DONE 2026-10-06, auth 26/chat 93/world 75/ai 46)
- [x] TICKET-032 — UI плашки Free/Pro и лимитов — `tickets/frontend/TICKET-032.md` (DONE 2026-10-06, vitest 21)

## Sprint 8 — Фронт-гибкость и надёжность → `tickets/frontend/` + `tickets/backend/`
- [x] TICKET-033 — Гарантированное отображение чатов и миров — `tickets/frontend/TICKET-033.md` (DONE 2026-10-06, vitest 25)
- [x] TICKET-034 — Удаление мира: guard по чатам + force — `tickets/backend/TICKET-034.md` (DONE 2026-10-06, world 77/chat 94/admin 41)
- [x] TICKET-035 — Редактирование чата/мира из сайдбара + модалка удаления — `tickets/frontend/TICKET-035.md` (DONE 2026-10-06, vitest 28)
- [x] TICKET-036 — Голосовой ввод — `tickets/frontend/TICKET-036.md` (DONE 2026-10-06, vitest 30)
- [x] TICKET-037 — Конструктор промптов — `tickets/frontend/TICKET-037.md` (DONE 2026-10-06, vitest 32)

## Sprint 9 — Стабильность, валидация и онбординг (v1.1) → `tickets/backend/` + `tickets/frontend/`
- [x] TICKET-038 — Стабильность запросов: rate-limit + фоновые сбои + герметичные тесты — `tickets/backend/TICKET-038.md` (DONE 2026-10-06, gateway 26, vitest 37)
- [x] TICKET-039 — Валидация миров: правила + русские сообщения — `tickets/backend/TICKET-039.md` (DONE 2026-10-06, world 77)
- [x] TICKET-040 — Конструктор мира: селекты, теги-чипсы, предпросмотр, удаление из сетки — `tickets/frontend/TICKET-040.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-041 — Настройки UX + надёжный туториал — `tickets/frontend/TICKET-041.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-042 — Промо Free/Pro + Free = 10 сообщений в день — `tickets/frontend/TICKET-042.md` (DONE 2026-10-06, vitest 37)

## Sprint 9 — follow-ups
- [x] TICKET-043 — «Мои миры»: удаление мира + сохранение списка чатов в сайдбаре — `tickets/frontend/TICKET-043.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-044 — UI-полировка: плавная анимация промо, Info-подсказки, сайдбар, контролы — `tickets/frontend/TICKET-044.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-045 — Палитры с собственным тёмным фоном + выбор модели только из доступных — `tickets/frontend/TICKET-045.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-046 — Выбор модели ИИ только в настройках и мини-панели чата — `tickets/frontend/TICKET-046.md` (DONE 2026-10-06, chat 95, vitest 37, smoke 65)

## Sprint 10 — Prod-чистота, контракты, гарантии → `tickets/release-qa/` + `tickets/backend/`
- [x] TICKET-047 — Prod-чистота: убрать лишние комментарии/демо-мусор — `tickets/release-qa/TICKET-047.md` (DONE 2026-10-06, vitest 37)
- [x] TICKET-048 — Аудит контрактов API/WS/SSE — `tickets/backend/TICKET-048.md` (DONE 2026-10-06, CONTRACTS.md + smoke)
- [x] TICKET-049 — Гарантированность jobs/очередей — `tickets/backend/TICKET-049.md` (DONE 2026-10-06, аудит + USER_GUIDE §10)

## Sprint 11 — Провайдеры realtime + конструктор + селекты → `tickets/backend/` + `tickets/frontend/`
- [x] TICKET-050 — Провайдер off → мгновенный перевод на дефолт + фронт — `tickets/backend/TICKET-050.md` (DONE 2026-10-06)
- [x] TICKET-051 — Конструктор мира: генерация всего — `tickets/frontend/TICKET-051.md` (DONE 2026-10-06, vitest 40)
- [x] TICKET-052 — Селекты в едином дизайне UiSelect — `tickets/frontend/TICKET-052.md` (DONE 2026-10-06, 0 native)

## Sprint 12 — Медиа S3 + профиль + админка → `tickets/devops/` + `tickets/backend/` + `tickets/frontend/`
- [x] TICKET-053 — MinIO S3 включён по умолчанию — `tickets/devops/TICKET-053.md` (DONE 2026-10-06)
- [x] TICKET-054 — Загрузка фото: профиль/миры/персоны/локации — `tickets/backend/TICKET-054.md` (DONE 2026-10-06)
- [x] TICKET-055 — Профиль + фото на фронте — `tickets/frontend/TICKET-055.md` (DONE 2026-10-06, vitest 40)
- [x] TICKET-056 — Админка: удобнее и гибче — `tickets/backend/TICKET-056.md` (DONE 2026-10-06, превью + S3 health)

## Sprint 13 — Гарантия
- [x] TICKET-057 — Финальная проверка всего функционала — `tickets/release-qa/TICKET-057.md` (DONE 2026-10-06, backend 326 + vitest 40 + smoke 72/72)

## Sprint 14 — Загрузка аватара + S3 везде
- [x] TICKET-058 — Загрузка аватара: boundary + автосохранение — `tickets/frontend/TICKET-058.md` (DONE 2026-10-06, vitest 40)
- [x] TICKET-059 — S3 везде: S3Mock + сквозная проверка — `tickets/devops/TICKET-059.md` (DONE 2026-10-06, S3 E2E identical)

## Sprint 14 — продолжение
- [x] TICKET-060 — Свой формат промпта для каждого чата — `tickets/backend/TICKET-060.md` (DONE 2026-10-06, chat 96)

## Sprint 15 — Чаты, миры, тексты, меню
- [x] TICKET-061 — Выбор модели только в настройках — `tickets/frontend/TICKET-061.md` (DONE 2026-10-06, vitest 40)
- [x] TICKET-062 — Редактирование мира отдельной страницей — `tickets/frontend/TICKET-062.md` (DONE 2026-10-06, vitest 40/build)
- [x] TICKET-063 — Тексты без «цитат» — `tickets/frontend/TICKET-063.md` (DONE 2026-10-06, vitest 40)
- [~] TICKET-064 — Порядок левого меню перетаскиванием — `tickets/frontend/TICKET-064.md` (SUPERSEDED, откат в 068)

## Sprint 16 — Автор мира
- [x] TICKET-065 — Создатель мира в API — `tickets/backend/TICKET-065.md` (DONE 2026-10-06, auth 27/world 79)
- [x] TICKET-066 — Фронт: создатель + карандаш только владельцу — `tickets/frontend/TICKET-066.md` (DONE 2026-10-06, vitest 45)

## Sprint 17 — Мир как шаблон
- [x] TICKET-067 — Играть только в своём мире — `tickets/backend/TICKET-067.md` (DONE 2026-10-06, chat 97)
- [x] TICKET-068 — Витрина + форк, без drag&drop — `tickets/frontend/TICKET-068.md` (DONE 2026-10-06, vitest 40)

## Sprint 18 — Каталог и профили авторов
- [x] TICKET-069 — Публичный профиль автора и его публичные миры — `tickets/backend/TICKET-069.md` (DONE 2026-10-06, auth 29/world 80)
- [x] TICKET-070 — «Каталог» и страница профиля `/u/:id` — `tickets/frontend/TICKET-070.md` (DONE 2026-10-06, vitest 40)

## Sprint 19 — Реальный LLM (OpenRouter / DeepSeek)
- [x] TICKET-071 — OpenRouter + DeepSeek V4.1 Flash, стабильный APP_KEY, таймаут AI — `tickets/devops/TICKET-071.md` (DONE 2026-10-06, gateway 26/ai 46)

## Sprint 20 — Отказоустойчивый и живой чат
- [x] TICKET-072 — Повтор при ошибке и анимированная генерация — `tickets/frontend/TICKET-072.md` (DONE 2026-10-06, vitest 42)

## Sprint 21 — Production hardening: критические дефекты → `tickets/backend/` + `tickets/ai-engineer/` + `tickets/devops/`
- [x] TICKET-073 — Админ-доступ по identity (не по заголовку) — `tickets/backend/TICKET-073.md`
- [x] TICKET-074 — admin: сброс пароля хэшируется — `tickets/backend/TICKET-074.md`
- [x] TICKET-075 — world: IDOR preview + скрытые сущности в шаринге — `tickets/backend/TICKET-075.md`
- [x] TICKET-076 — Медиа: расширение из MIME — `tickets/backend/TICKET-076.md`
- [x] TICKET-077 — chat: модерация edit + settings allowlist + лимит — `tickets/backend/TICKET-077.md`
- [x] TICKET-078 — ai: null-поля, overflow, SSRF — `tickets/ai-engineer/TICKET-078.md`
- [x] TICKET-079 — gateway: request_id, негативный кэш, throttle — `tickets/devops/TICKET-079.md`

## Sprint 22 — Architecture → `tickets/backend/` + `tickets/ai-engineer/` + `tickets/frontend/`
- [ ] TICKET-080 — chat: ChatAuthorization + доменные исключения — `tickets/backend/TICKET-080.md`
- [ ] TICKET-081 — ai: FormRequest+Service+Resource — `tickets/ai-engineer/TICKET-081.md`
- [x] TICKET-082 — world: декомпозиция + атомарный счётчик + slug — `tickets/backend/TICKET-082.md`
- [x] TICKET-083 — frontend: realtime lifecycle + состояние + markdown singleton — `tickets/frontend/TICKET-083.md`

## Sprint 23 — Strict typing & static analysis → `tickets/devops/` + `tickets/frontend/`
- [x] TICKET-084 — Larastan + declare(strict_types) — `tickets/devops/TICKET-084.md`
- [ ] TICKET-085 — frontend: строгие типы вместо кастов — `tickets/frontend/TICKET-085.md`

## Sprint 24 — Tests → `tickets/release-qa/` + `tickets/frontend/`
- [ ] TICKET-086 — тесты на закрытые дефекты — `tickets/release-qa/TICKET-086.md`
- [ ] TICKET-087 — frontend: тесты SSE/realtime/markdown — `tickets/frontend/TICKET-087.md`

## Sprint 25 — Database → `tickets/backend/`
- [x] TICKET-088 — индексы, partial-unique, constraints — `tickets/backend/TICKET-088.md`

## Sprint 26 — Performance → `tickets/backend/`
- [ ] TICKET-089 — admin: N+1 — `tickets/backend/TICKET-089.md`
- [ ] TICKET-090 — world/chat: кэш каталога и внешние вызовы — `tickets/backend/TICKET-090.md`

## Sprint 27 — Security & reliability → `tickets/backend/`
- [x] TICKET-091 — rate limiting + CORS — `tickets/backend/TICKET-091.md`
- [x] TICKET-092 — broadcasting config, таймауты LLM, идемпотентность — `tickets/backend/TICKET-092.md`

## Sprint 28 — Observability & infra → `tickets/devops/` + `tickets/release-qa/`
- [x] TICKET-093 — CI/CD pipeline — `tickets/devops/TICKET-093.md`
- [x] TICKET-094 — логи, schedule, пустые catch — `tickets/release-qa/TICKET-094.md`

## Sprint 29 — Cleanup → `tickets/release-qa/`
- [x] TICKET-095 — мёртвый код/зависимости/конфиги — `tickets/release-qa/TICKET-095.md`

## Sprint 30 — Documentation → `tickets/release-qa/`
- [x] TICKET-096 — AI_PROJECT_GUIDE.md — `tickets/release-qa/TICKET-096.md`

## Sprint 31 — Chat UX → `tickets/frontend/`
- [x] TICKET-097 — UX чата: генерация, markdown+формулы, голос — `tickets/frontend/TICKET-097.md`

## Sprint 32 — Chat as the heart: надёжность, рендер, стиль → `tickets/backend/` + `tickets/ai-engineer/` + `tickets/frontend/`
- [x] TICKET-098 — chat: надёжный stop генерации — `tickets/backend/TICKET-098.md`
- [x] TICKET-099 — ai: отмена и таймауты стрима — `tickets/backend/TICKET-099.md`
- [x] TICKET-100 — ai: «живой» стиль ответов (настройка диалога) — `tickets/ai-engineer/TICKET-100.md`
- [x] TICKET-101 — frontend: markdown + LaTeX рендер — `tickets/frontend/TICKET-101.md`
- [x] TICKET-102 — frontend: плавный стриминг и stop UX — `tickets/frontend/TICKET-102.md`
- [x] TICKET-103 — frontend: современные бабблы + стиль чата — `tickets/frontend/TICKET-103.md`
- [x] TICKET-104 — frontend: настройки микрофона + чистка композера — `tickets/frontend/TICKET-104.md`
- [x] TICKET-107 — chat: переключение ветки варианта инвалидирует поздние сообщения — `tickets/backend/TICKET-107.md`

## Sprint 33 — Providers: дешёвые NSFW/RP-модели → `tickets/ai-engineer/` + `tickets/frontend/`
- [x] TICKET-105 — ai: пресеты OpenRouter (NSFW/RP, дешёвые) — `tickets/ai-engineer/TICKET-105.md`
- [x] TICKET-106 — frontend: выбор модели на чат — `tickets/frontend/TICKET-106.md`
- [x] TICKET-108 — chat: провайдер скрыт, выводится из модели — `tickets/backend/TICKET-108.md`
- [x] TICKET-109 — ai: не выводить служебные заголовки + мусор визарда — `tickets/ai-engineer/TICKET-109.md`

## Техдолг

Реестр осознанно отложенного: `tickets/TECH_DEBT.md` (TD-001…TD-004).

## Production-hardening (спринты 21–30) — итог
- DONE: 073–079 (критические дефекты), 082, 083 (архитектура), 084 (Larastan+strict_types), 088 (БД),
  091, 092 (security/reliability), 093 (CI), 094 (observability), 095 (cleanup, частично), 096 (AI_PROJECT_GUIDE.md).
- ОТЛОЖЕНО (backlog): 080 (единый ChatAuthorization + доменные исключения), 081 (ai FormRequest/Service/Resource),
  085 (frontend строгие типы), 086/087 (расширенные тестовые сюиты SSE/realtime/media).
- Качество на конец: backend 353 теста, frontend 42; smoke 72/72; `composer analyse` 7/7; pint 7/7; CI добавлен.

## BLOCKED
_Пусто (chat-share из 009 реализован в 010)._

## Архитектурные отклонения Sprint 2
- Job'ы очередей живут в chat-service (владелец chat_db), ai-orchestrator — LLM-шлюз (`/internal/llm/*`). Horizon обрабатывает `ai-replies,location-detect,summaries,default` (compose-сервис `horizon`, profiles: sprint2).

---
**Как взять тикет в работу (для ИИ):** прочитай `AI_WORKFLOW.md` → прочитай `README.md` папки роли тикета → открой файл тикета → смени его `Status: TODO` → `IN_PROGRESS` → при финише `DONE` + обнови этот BOARD.
