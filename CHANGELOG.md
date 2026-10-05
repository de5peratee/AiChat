# CHANGELOG — AI-Chat RPG MVP

## MVP (тикеты 001–024) — что умеет

- **Инфраструктура**: `docker compose up` поднимает Postgres 16 + pgvector, Redis, MinIO (профиль `media`), MailHog, 6 сервисов, Horizon и фронт; `make up-all` + `make seed` — демо за 5 минут.
- **Auth**: регистрация/логин (Sanctum, токен 30 дней), профиль, возрастное подтверждение, user-персоны (default подставляется в чаты), `activity_log`.
- **Миры**: CRUD с tagline/tags/тоном/видимостью, FTS-поиск (GIN), фильтры, fork, публичный шаринг `/s/{token}` (питч без «кухни»), скрытие по жалобам.
- **Персоны**: поля уровня C.AI (tagline, поведенческий характер, стиль, питч, examples, до 5 greetings), definition-сборщик (front-load), аватары, feedback-агрегат.
- **Локации и лор**: локации со стартом и реордером, World-Info lore-записи по ключевым словам (always_on/priority/бюджет 800 токенов).
- **Промт-шаблоны**: 5 системных + свои, preview с плейсхолдерами и token-бюджетом.
- **Чаты**: snapshot системного промта, смена модели/шаблона mid-chat, стриминг SSE, очередь сообщений во время стрима, Stop → partial, regenerate со свайпами вариантов, edit&resubmit, rate, delete, поиск, пины/архив, export/import, fork-from-message.
- **AI-оркестратор**: OpenAI/Ollama/Fake за единым интерфейсом, ретраи с backoff, fallback-модель, circuit-breaker, лог `ai_requests`, JSON-классификатор локаций, саммари/rename/lore-idea.
- **Память**: авто-саммари каждые 20 сообщений + AI-пины, ручная правка саммари и пины, pgvector-заглушка `memory_embeddings`.
- **Реалтайм**: Reverb-каналы `private-chat.*`/`private-world.*`, события `message.chunk/completed`, `location.changed` (и в мир), `chat.summarized`, авторизация каналов через gateway (pusher-подпись, кэш 30с).
- **Модерация/безопасность**: keyword + опциональный LLM pre-check (block → 422, warn → флаг), NSFW-gate 18+, жалобы с порогом скрытия, честный лимит Free (обе стороны) с 429/Retry-After, кредиты-заглушка (`credits_ledger`, 1/сообщение), `user_api_keys` под BYOK.
- **Frontend**: SPA (Vue 3 + TS strict + Pinia + Tailwind) — авторизация, витрина миров, визард с ИИ-лором и токен-метром, чат с оптимистичным UI, свайпами, Memories hub, usage-бар, правая панель с живой локацией, Ctrl+K, тёмная/светлая тема, мобильный drawer/bottom-sheet.
- **QA**: 239 backend-тестов (покрытие 90–98% по сервисам), vitest, pint/eslint/typecheck/build чистые, Postman-коллекция (52 запроса), CHECKLIST.md.

## v2 (заложены таблицы/поля, логики нет)

TTS/голос и звонки; генерация изображений в чате и обложек (кредиты); групповые чаты (`chat_participants`); RAG/векторная память (`memory_embeddings`); web search с цитированием; automations; SSO/OIDC + RBAC; Canvas/артефакты; маркетплейс миров и выплаты создателям; подписки/биллинг (честный block при overdraft); BYOK; мобильные приложения. Обоснование — `RESEARCH.md`.

## UX-итерация: плоский фронт + ресурсная админка — 2026-10-05

- **Фронт**: кнопки стали плоскими (убран градиент/тень/подъём, hover — затемнение фона, токен `accent-ink`);
  палитры в настройках — компактные круглые свотчи без подписей, добавлены «Кофейная» (коричневая) и «Солнечная»
  (жёлтая, с тёмным текстом на акценте) — всего 6 палитр.
- **Админка переведена на MoonShine-ресурсы** вместо самописной страницы: `ReportResource` (жалобы с действиями
  «Принять/Отклонить» прямо в строке, подтверждение + тост), `ModerationResource`, `PlatformUserResource`,
  `AiRequestResource`, `CreditsLedgerResource` — read-only, с поиском, фильтрами и сортировкой.
- Кастомный дашборд «Обзор» с метриками и быстрыми действиями; кастомный профиль админа (имя, e-mail, аватар-ссылка,
  смена пароля); русская локаль MoonShine; палитра sky и фирменный `admin.css` (плоские кнопки, радиусы, спокойные таблицы).
- Тесты: admin 16 (дашборд/ресурсы/профиль/approve-reject/ru-локаль), smoke 50.

## Фиксы по итогам ручной проверки — 2026-10-05

- **Админка**: seed-пароль был plaintext → MoonShine падал с «This password does not use the Bcrypt algorithm»
  (теперь `AdminUser` с cast `hashed` + лечащий seeder); `ModerationPage` не реализовывала `components()` и не была
  зарегистрирована в ядре → дашборд 500 и меню 404 (исправлено, покрыто тестами).
- **Профиль**: `PATCH /me` из UI не персистился в localStorage (имя «откатывалось» после перезагрузки) — добавлен
  `auth.updateProfile` (стор + сессия) и отдельная страница `/profile`; ссылки из сайдбара.
- **Оформление**: валидация темы из localStorage; кастомизируемые палитры (sky/emerald/amber/rose) с переключателем
  в настройках, persist и `data-palette`; палитра применяется мгновенно, фронт-тесты на все палитры.
- **Сайдбар**: отсутствовал импорт `Sparkles` (пустой логотип), при сворачивании заголовок вылезал за 72px, не было
  `overflow-hidden`; мобильный drawer наследовал свёрнутость и дублировал запросы (теперь `force-expanded` + рендер
  только на desktop по media query).
- **Тесты**: admin 12, gateway 17 (+проброс PATCH /me), frontend vitest 10 (+ui/auth), smoke 49/49
  (+вход в MoonShine, дашборд/модерация, переименование профиля, валидация, аватар).

## Пост-MVP полировка (дизайн + админка) — 2026-10-05

- **Дизайн-система**: бело-glass тема по умолчанию (белые стеклянные панели, backdrop-blur, mesh-градиент, акцент blue→sky;
  фиолетовый запрещён), тёмная «графитовая» вторичная; гайд `tickets/frontend/DESIGN.md` (обязателен для фронта/дизайна).
- **Иконки**: все эмодзи в UI заменены на SVG `lucide-vue-next` (~25 иконок), иконочные кнопки с aria-label.
- **Скелетоны и анимации**: единый `.skeleton` (shimmer), `SkeletonWorldGrid`/`SkeletonChat`, тонкая полоса подгрузки в AppShell,
  каскадное появление карточек/сообщений, page-transitions, `prefers-reduced-motion`.
- **Админка**: отдельный `admin-service` на MoonShine (:8086) — авторизация, страница «Модерация» (жалобы с одобрением/отклонением,
  flagged, AI-запросы, кредиты, юзеры), cross-DB read-only проекции, internal-ручка `POST /internal/reports/{id}/moderate`.
- **Тесты**: +9 admin-service, +1 internal moderate, smoke-скрипт `infra/scripts/smoke.sh` (42 проверки, PASS=42);
  всего 253 backend-теста; покрытие 90–98%.
- **Фикс**: возрастной гейт теперь перечитывает пользователя свежим запросом (подтверждение 18+ действует сразу, без 60с-кэша).

## Отклонения MVP

- Laravel 12 вместо 11 (11.x EOL, Composer blocked advisories).
- Job'ы очередей — в chat-service (владелец `chat_db`), ai-orchestrator — LLM-шлюз.
- MinIO за профилем `media` (локальный public-диск для аватаров).
- shadcn-vue не подключён — UI-примитивы на Tailwind-токенах.
- `system_prompt` live-превью в визарде и `context_estimate` usage-бара считаются на клиенте.
