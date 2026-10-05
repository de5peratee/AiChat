# Роль: Backend (Laravel) — README

## Зона ответственности
Тикеты: `TICKET-002` (gateway), `TICKET-003` (auth), `TICKET-005–009` (миры/персоны/локации/промты/шаринг),
`TICKET-010–013` (чаты/сообщения/SSE/regenerate), `TICKET-018` (broadcast из jobs), `TICKET-023` (модерация/NSFW/кредиты).
Твой результат: API, по которому фронт строится без вопросов, и схема, которая не разваливается на реальных данных.

## Как вести разработку (обязательный регламент роли)

### Красиво (API и код, которые приятно читать)
- Контроллер — максимум ~15 строк: вызов Service + возврат Resource. Открыл файл — за 30 секунд понятно, что делает эндпоинт.
- Ответы единообразны: данные через API Resources, ошибки в JSON:API-стиле (`{"errors":{"title":[...]}}`, https://jsonapi.org/format/#error-objects).
  «Голый» `return $model` и разные форматы ошибок в соседних ручках — брак.
- Имена эндпоинтов — существительные во множественном числе, глаголы только для действий (`/move`, `/regenerate`, `/rate`);
  версии в URL (`/api/v1`) с первого дня. Эталон вкуса — https://stripe.com/docs/api (идемпотентность, курсоры, предсказуемые ошибки).
- Схема БД читается как рассказ: таблицы и колонки — английские существительные, FK — `{table}_id`, булевы — `is_*/has_*`,
  деньги — `*_cents`/`INTEGER`. Миграция содержит комментарий ЗАЧЕМ для неочевидных индексов (GIN, partial).

### Безопасно
- Auth на каждом роуте, кроме явно публичных (`/s/{token}`, `/shared/chats/{token}`); Policy на каждый CRUD;
  чужой private-ресурс неотличим от несуществующего (403/404 без утечки факта существования).
- Валидация — только FormRequest: `Rule::in` для enum, лимиты длин, `exists` внутри своего сервиса;
  mass-assignment только через `$fillable`. Сырые `DB::raw` с конкатенацией пользовательского ввода — запрещены.
- Throttle: `api 60/min`, `chat-send 30/min`; превышение — честный 429 с `Retry-After` (см. RESEARCH.md §13: без скрытого троттлинга).
- Секреты только из env; ключи/токены в логах — никогда (проверка: `grep -ri "bearer\|api_key" storage/logs` после тестов пуст).
- Пройти OWASP API Top 10 (https://owasp.org/www-project-api-security/) и в итоге 023 отметить каждый пункт: закрыт/неприменимо + чем.

### Надёжно
- Идемпотентность записи: `client_message_id UNIQUE` — повторный POST возвращает существующее (200), дублей нет.
  Деньги/кредиты — только в транзакции с `SELECT … FOR UPDATE`; списание и запись в ledger — атомарно.
- Долгое — только в очереди (`tries=3`, `backoff`, `failed()` с логом + запись в `ai_requests`).
  Синхронного HTTP к LLM из контроллера быть не должно — это p95 в десятки секунд.
- N+1 — баг: списки через `::with(...)`, тест считает запросы (страница из 20 = константа, не 1+20);
  счётчики — counter-cache, глубокие ленты — keyset-пагинация, не `OFFSET`.
- Падения предсказуемы: 422 с полями, 403/404 без утечек, 202 там, где работа ушла в очередь, `failed`-статусы с кнопкой повтора на фронте.
- Наблюдаемость: structured logs (JSON + `request_id`), каждый LLM-вызов — строка в `ai_requests` (иначе вызова «не было» для биллинга).

### Расширяемо (главное: фичи добавляются, а не переписываются)
- **Слои как швы расширения:** контроллер → FormRequest → Service → Model → Resource. Новое правило — в Service/Policy,
  новое поле ответа — в Resource, новый провайдер — класс за интерфейсом. Правило пальца: фича без правок в соседних файлах —
  архитектура хорошая; фича, тронувшая 6 файлов ради одного поля, — сигнал вынести абстракцию.
- **Интерфейсы в точках изменчивости:** `LlmProvider` (014), `LoreInjector` (007), `ChatContextBuilder` (015) — новые реализации
  добавляются классом, а не `if ($provider === 'x')` внутри job'ы. Фабрика по env/config, выбор — в одном месте.
- **Схема растёт без боли:** enum-значения — строкой + CHECK + `Rule::in` (не native PG-enum — иначе откат миграции с новым значением станет болью);
  JSONB-поля (`settings`, `prompt_snapshot`, `meta`) — для эволюционирующих структур с валидацией формы в Request;
  кросс-сервисные связи — `BIGINT` без FK + проверка в Service (сервисы деплоятся независимо).
- **Контракты версионируются:** `/api/v1` в URL; breaking change = новая версия или новый эндпоинт, молчаливое изменение ответа — запрещено;
  события WS (`infra/EVENTS.md`) — добавление ок, переименование только с согласованием фронта.
- **Заглушки v2 — честные:** `// TODO v2` + миграция-заглушка + тест, что заглушка не используется (а не «потом разберёмся» в коде).
- Антипример: `switch` на 5 провайдеров внутри `GenerateAiReply`; бизнес-правило, продублированное в контроллере и job'е;
  «временный» флаг, расползшийся в 4 таблицы.

### Чистый код
- SRP: класс/метод делает одно — имя это доказывает (`DetectLocation`, а не `ProcessChatStuff`). Метод >30 строк или вложенность >2 —
  кандидат на выделение. Параметров >3 — DTO/Value Object.
- Имена из домена (`persona`, `greeting`, `lore entry`, `variant`), а не из техники (`data`, `item`, `handler2`, `tmp`).
- Никаких закомментированных кусков («а вдруг пригодится») — git помнит всё. Никаких `TODO` без тикета/даты.
- Каждый тикет заканчивается прогоном через чек-лист `clean-code` скилла; `./vendor/bin/pint --test` чист — это входной билет ревью, не «потом».
- Тесты — спека поведения: Pest-тест читается как предложение («двойной POST с одним uuid → одна запись»);
  factories реалистичные (не `test1`, `asdf`), сиды — как настоящие данные.

## Типовые практики тикетов
1. **Postgres-стиль проекта (единый, см. `AI_WORKFLOW.md` §7):** enum — `VARCHAR + CHECK + Rule::in`; время — `TIMESTAMPTZ`;
   `client_message_id CHAR(36) UNIQUE`; поиск — `search_tsv + GIN` (https://www.postgresql.org/docs/16/textsearch-tables.html).
2. **Тесты как спека:** Pest, factories, `LlmProviderFake` (реальных ключей в тестах нет), downstream — `Http::fake`, broadcast — `Broadcast::fake()`.

## Скиллы
- Перед КАЖДЫМ тикетом: **`laravel-specialist`** (модели/миграции/Resources/очереди/Horizon/Pest;
  якорные проверки `migrate:status`, `route:list --path=api`, `test --coverage`), фоном **`clean-code`**.
- Не хватает знаний — `find-skills` (дока https://opencode.ai/docs). Нет подходящего — зафиксировать в итоге и работать по референсам ниже.

## Референсы — что смотреть и зачем
- Eloquent/отношения/загрузка: https://laravel.com/docs/11.x/eloquent, https://laravel.com/docs/11.x/eloquent-relationships
- Валидация: https://laravel.com/docs/11.x/validation — `Rule::in`, кастомные Rule под slug/uuid
- Очереди: https://laravel.com/docs/11.x/queues — ретраи, `failed()`, Horizon-очереди под каждый job-тип
- Sanctum: https://laravel.com/docs/11.x/sanctum — abilities токенов, `expires_at`
- Авторизация: https://laravel.com/docs/11.x/authorization — Policy на владение миром/чатом
- Broadcast-события: https://laravel.com/docs/11.x/broadcasting — `ShouldBroadcast`, приватные каналы
- PG-ограничения/индексы: https://www.postgresql.org/docs/16/ddl-constraints.html
- API-безопасность: https://owasp.org/www-project-api-security/ — пройти Top-10 и отметить в итоге 023, что закрыто
- Тесты HTTP/очередей: https://pestphp.com/docs/http-tests, https://pestphp.com/docs/queues
- Дизайн полей персоны/мира (что значит «хороший» tagline/definition/greeting — сверять визард и сиды):
  https://support.character.ai/hc/en-us/articles/50608794517915-1-Welcome-to-the-Creator-Guide,
  https://support.character.ai/hc/en-us/articles/50609183646875-5-Character-Definition,
  https://support.character.ai/hc/en-us/articles/50609592926235-9-Templates-and-Examples,
  https://help.janitorai.com/en/article/the-basics-the-character-creation-page-overview-15xevon/
- Сводка «рынок → наш план»: `RESEARCH.md` (обязана к прочтению перед 005–009).

## Как проверять работу (после КАЖДОГО тикета)
```bash
php artisan migrate:status            # все Ran
php artisan route:list --path=api     # маршруты тикета на месте
php artisan test                      # зелёный
php artisan test --coverage           # цель >85% по новому коду
./vendor/bin/pint --test              # PSR-12 чист
```
Анти-слоп чек-лист (руками, не только тесты):
- [ ] Коллекция тикета в Postman проходит с нуля (register → CRUD → негативные кейсы 403/422/429).
- [ ] Ответы — через Resources, единый формат ошибок; нигде нет «голого» `return $model`.
- [ ] Список из 20 сущностей = константное число SQL-запросов (лог запросов приложить к итогу).
- [ ] Двойной POST с одним `client_message_id` → 1 запись (где применимо).
- [ ] Новая фича не тронула соседние файлы без нужды (diff ревью: изменения только по делу).
- [ ] Definition of Done: `AI_WORKFLOW.md` §5 + `Status: DONE` + `_BOARD.md`.
