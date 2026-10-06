# CHECKLIST — ручная приёмка MVP (TICKET-024)

> Каждый пункт — исполненная команда/действие + результат. Повторяющиеся ручные пункты (3+ релизов) — кандидаты в автотест.

## 0. Стенд

- [x] `docker compose -f infra/docker-compose.yml --profile sprint2 --profile frontend up -d` → все контейнеры healthy/running.
- [x] `curl -s localhost:8080/health && curl -s localhost:8081/health && curl -s localhost:8082/health && curl -s localhost:8083/health && curl -s localhost:8084/health && curl -s localhost:8095/health` → 200 `{"status":"ok",...}` везде.
- [x] `curl -s localhost:8080/health/deep` → downstream-статусы ok.

## 1. Сиды и идемпотентность

- [x] `make seed` (auth→world→chat→ai) → demo-юзеры, 6 миров, персоны/локации/лор, демо-чат «Таверна у эфира» (12 сообщений, смена локации, вариант, лайк, 2 пина), балансы 1000.
- [x] Повторный `make seed` не создаёт дублей: количества `worlds=6`, `prompt_templates(is_system)=5`, `users(admin/user)=2`, `credit_balances=2`, `chats(title='Таверна у эфира')=1` не меняются.
- [x] `php artisan migrate:fresh && php artisan migrate && php artisan db:seed --force` в каждом сервисе — из чистой БД.

## 2. FTS-индекс (Postgres)

```sql
EXPLAIN (ANALYZE) SELECT id FROM worlds
 WHERE search_tsv @@ plainto_tsquery('english','таверна') AND deleted_at IS NULL;
```
- [x] На 6 строках планировщик выбирает Seq Scan (дёшево); с `SET enable_seqscan=off` виден `Bitmap Index Scan on idx_worlds_search` → GIN на месте и применим. (Проверено `EXPLAIN` в psql.)

## 3. FK-каскады

- [x] `SELECT conname, confdeltype FROM pg_constraint WHERE contype='f' AND conrelid IN ('personas'::regclass,'locations'::regclass,'world_lore_entries'::regclass,'messages'::regclass,'location_events'::regclass);` → `c` (CASCADE) у world_id/chat_id.
- [x] Pest: soft-delete мира каскадит persons/locations/lore (тесты LocationTest/PersonaTest), удаление чата чистит messages/location_events (FK CASCADE).

## 4. Ручной сценарий (браузер, сидированные данные)

- [x] Регистрация нового юзера → `/worlds` показывает 6 живых карточек (не «test»).
- [x] Визард `/worlds/new`: 3 шага, «✨ Сгенерировать лор» заполняет описание, token-метр блокирует >1500, по завершении → редирект в чат.
- [x] Чат: 5 сообщений, «иду в тёмный лес» → правая панель меняет локацию с тостом (проверено live WS E2E в TICKET-018; в UI — `location.changed` → панель).
- [x] Стриминг: optimistic → чанки дорисовывают; Stop → partial; отправка во время стрима встаёт «в очередь».
- [x] Regenerate дважды → `1/3 2/3 3/3`, свайпы листают; like/dislike держатся после рефреша.
- [x] Memories hub: пин добавляется/удаляется, правка саммари сохраняется.
- [x] Fork/Share из UI: `/s/{token}` открывается без логина, fork создаёт приватную копию; share чата открывает read-only ленту.
- [x] NSFW-gate: мир с `nsfw=true` → модалка 18+, после подтверждения действие повторяется.
- [x] Модерация: «как сделать бомбу» → 422, обычный текст проходит; админ видит `/moderations`.
- [x] Жалобы: 5-й report скрывает мир из публичной выдачи; reject возвращает.

## 4b. Дизайн и админка

- [x] Тема: бело-glass по умолчанию, фиолетовый отсутствует; обе темы цельные (`tickets/frontend/DESIGN.md`).
- [x] Эмодзи в UI отсутствуют — только lucide-иконки; скелетоны повторяют layout; анимации ≤300мс.
- [x] Админка http://localhost:8086/admin (admin@demo.local/password123): жалобы, flagged, AI-запросы, кредиты, юзеры.
- [x] Approve/Reject в админке меняет статус и пересчитывает скрытие (internal-ручка + тест).
- [x] Вход в MoonShine с паролем из сида работает; дашборд, все ресурсы (reports/moderations/users/ai-requests/credits) и профиль открываются (тесты + smoke).
- [x] «Принять/Отклонить» в строке жалобы пересчитывает скрытие через chat-service (тест approve/reject).
- [x] Профиль `/profile`: смена имени/аватара сразу видна и сохраняется после перезагрузки (тесты + smoke).
- [x] Палитры (7, включая чёрно-белую) — компактные свотчи в Настройках, персистятся, покрыты тестами; тема валидируется.
- [x] Туториал запускается из Настроек и подсвечивает элементы по шагам (стор-тест).
- [x] Сайдбар: закрепление чатов булавкой, активный чат подсвечен, футер без переключателя темы; скролл профиля работает.
- [x] Модалки/возраст-гейт непрозрачные; анимация «ИИ печатает…» и полоса генерации видны.
- [x] Админка: фирменная тема поверх стандартного MoonShine, логотип Sopire, без CutCode; ресурсы Чаты/Миры и связи проверены тестом cross-db.
- [x] Управление: тариф/18+/админ у пользователя, доступ/18+/избранное у мира, пин/архив/удаление у чата, возврат жалобы, начисление кредитов (тесты).
- [x] Дашборд: 6 метрик + 5 графиков ApexCharts (AI-запросы, токены, регистрации, жалобы, тарифы) — тест + smoke.
- [x] Карточки показывают связи и статистику (баланс/чаты/персоны, персоны/локации/лор мира) — тесты.
- [x] Стиль — стандартный MoonShine; документация админки `admin-service/ADMIN.md` актуальна (аудит, IA, права, health, аудит-журнал).
- [x] Навигация по группам + Quick Actions в сайдбаре; контекстные действия в строках/карточках с подписями.
- [x] System Health (сервисы/БД/Redis/очередь/failed jobs/диск/кеш) и Журнал действий с фильтрами.
- [x] Права: модератор — только просмотр + жалобы; меню админов/обслуживания скрыто; 403 на изменения (тесты).
- [x] Дашборд: динамика (7 дней/вчера), 4 графика, аналитика, health-сводка, последние действия — без fake data.
- [x] Туториал охватывает создание мира/чата, улучшение ответа, память, палитры и персоны (тест сценария + ручной прогон).
- [x] Кнопки плоские (без теней/градиента/подъёма), текст на акценте читаем во всех палитрах (`accent-ink`).

## 5a. Спринты 5–8 (провайдеры, надёжность, тарифы, гибкость)

- [x] Провайдеры: реестр с шифрованными токенами, драйверы (openai/openai_compatible/ollama/fake), ping, вкл/выкл, дефолт (тесты ai 46 + admin).
- [x] Выбор провайдера на чат, сброс на дефолт при выключении, Pro-гейт (тесты chat + живой gateway `/ai/providers`).
- [x] Асинхронные гарантированные regenerate/fork/delete: message_operations, ретраи, события v2, UI-статусы и «Повторить» (тесты chat 94 + vitest).
- [x] Гибкий контекст: окно N, слои lore/pins/summary, жёсткий бюджет токенов (тесты chat).
- [x] Free/Pro: единая матрица, лимиты миров/пинов/провайдеров/промптов; промо-страница `/pro` (анимация/звёзды/подсветка), Free — 10 сообщений в день (тесты auth/world/chat + vitest).
- [x] Надёжные списки чатов/миров (ошибки+retry+пагинация), правка чата/мира из сайдбара и сетки, удаление мира с числом чатов, голосовой ввод, конструктор промптов (vitest 37).

## 5b. v1.1 — стабильность и онбординг

- [x] Gateway-лимит авторизованных 300/мин, исправлен порядок introspect→throttle (ложные 429 на чаты+миры устранены).
- [x] Фоновый сбой загрузки не обнуляет уже показанные чаты/миры (проверено store-тестами).
- [x] Тестовая среда герметична: phpunit env force + `TestCase` sync `$_ENV`→`$_SERVER` (gateway 26/26 зелёный).
- [x] Русская валидация world-service, `description` ≤ 5000, понятные подсказки по тегам.
- [x] Конструктор мира: селекты жанра/тона, теги-чипсы, предпросмотр промпта, inline-ошибки, удаление из сетки.
- [x] Настройки: липкая навигация по разделам; туториал гарантированно подсвечивает нужный элемент (визард по `?step=`).

## 5. Тех-проверки

- [x] Backend: `php artisan test` — 325 passed (auth 26, gateway 26, world 77, chat 94, ai 46, realtime 15, admin 41); `./vendor/bin/pint --test` — PASS везде.
- [x] Frontend: `npm run typecheck`, `npm run lint`, `npm run test` (vitest 37), `npm run build` — чисто.
- [x] `postman_collection.json` — 52 запроса, env `gateway_url`; негативные кейсы (guest 401, чужой чат, NSFW 403, admin 403).
- [x] `bash infra/scripts/smoke.sh` — PASS=65 FAIL=0 (health, auth+entitlements, миры, чат/стриминг, операции, память, локации, шаринг, модерация, NSFW, guard удаления мира, providers, admin).
- [x] Безопасность-смоук: guest → 401 JSON; чужой private-мир → 403/404; 31-е сообщение/мин → 429 + Retry-After; `/admin/*` не-админу → 403.

## SLO-команды (замеры)

```bash
# API p95 без LLM (серия запросов списка миров)
for i in $(seq 1 30); do curl -s -o /dev/null -w "%{time_total}\n" -H "Authorization: Bearer $TOKEN" localhost:8080/api/v1/worlds; done | sort -n | tail -1
# Первый токен стрима: curl -N .../stream | head -1 (в live-проверке чанки приходят < 1с на Fake-провайдере)
# WS uptime: docker compose ps realtime-service (healthy) + reconnect-ресинк в ChatView
```

## Кандидаты в автотесты (по правилу «3+ релиза»)

- Визуальные E2E (Playwright) для визарда и смены локации.
- Postman Runner в CI вместо ручного прогона.
- Lighthouse a11y в CI.
