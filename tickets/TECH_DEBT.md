# TECH DEBT — реестр технического долга

> Не блокирует функциональность; чинится отдельными коммитами, когда есть окно. Правила:
> добавляем сюда всё, что осознанно оставлено «на потом», с конкретным планом закрытия.
> Историю статусов ведём здесь, прогресс тикетов — в `_BOARD.md`.

| ID | Область | Приоритет | Статус |
|----|---------|-----------|--------|
| TD-001 | admin-service | medium | OPEN |
| TD-002 | static analysis | medium | OPEN |
| TD-003 | chat-service | medium | OPEN |
| TD-004 | cleanup | low | OPEN |

## TD-004. Остаточный технический мусор

- **Где**: stock-ассеты и пустые конфиги API-сервисов (`resources/*`, `vite`, `package.json`,
  `database/database.sqlite`, `welcome.blade.php`), неиспользуемые dev-зависимости (`mockery`, `sail`, `pail`,
  `dedoc/scramble` в admin-service), мёртвые поля (`worlds.is_featured`, `messages.tokens_in`),
  `config/auth.php` с несуществующим `App\Models\User`, сброс chat/worlds-сторов при logout.
- **Почему долг**: не влияет на рантайм, но засоряет репозиторий и усложняет навигацию/сборку.
- **Как закрыть**: пофайлово удалять под тестами; `composer remove`/`npm uninstall` для зависимостей.
- **Оценка**: ~0.5–1 день.

## TD-003. Надёжность LLM-стрима и дневного лимита

- **Где**: `chat-service/app/Jobs/GenerateAiReply.php` (catch стрима), `SendGateService` + `MessageService::send`.
- **Сейчас**: ошибка LLM-стрима сохраняется как `failed` и не ретраится (`tries` действует только до начала стрима);
  проверка дневного лимита и вставка сообщения не атомарны (TOCTOU при параллельных отправках).
- **Почему долг**: повтор стрима дублирует уже отданный клиенту текст; атомарная резервация лимита требует
  отдельной таблицы/счётчика.
- **Как закрыть**: (1) идемпотентный retry с dedup по `operation_id` и сбросом частичного вывода;
  (2) счётчик дневной квоты с атомарным `increment` + проверкой под транзакцией.
- **Оценка**: ~1–2 дня.

## TD-002. PHPStan/Larastan baseline → обнуление

- **Где**: `*/phpstan-baseline.neon` (chat 61, admin 194, world 95, auth 20, ai 5, gateway 1; realtime 0).
- **Сейчас**: `composer analyse` (level 5) зелёный, но legacy-ошибки подавлены baseline, чтобы CI ловил только новые.
- **Почему долг**: большинство записей — отсутствие `@property`-аннотаций у Eloquent-моделей и типов
  у `array`/`mixed` в сервисах; это реальные пробелы типизации, а не ложные срабатывания.
- **Как закрыть**: добавить `@property`/`@property-read` в модели (или `laravel-ide-helper`),
  типизировать DTO/сервисы, затем перегенерировать baseline и понижать его до нуля; далее поднять level до 6–8.
- **Оценка**: по 1–2 сервиса за итерацию.

## TD-001. Доменные статусы → backed-enum вместо мапперов в страницах

- **Где**: `admin-service/app/MoonShine/Resources/Concerns/TranslatesAdminValues.php` и страницы
  `Report{Index,Detail}Page`, `Moderation{Index,Detail}Page`, `AiRequest{Index,Detail}Page`,
  `Activity{Index,Detail}Page`, `CreditsLedger{Index,Detail}Page`, `World{Index,Detail}Page`.
- **Сейчас**: русские подписи и цвета технических значений (`open/approved/rejected`, `hate/sexual/violence/self-harm/spam/other`,
  `allow/warn/block`, `ok/error/fallback`, жанры, доступы, `ref_type`) заданы `match`-мапперами в трейте,
  значения дублируются в фильтрах/опциях.
- **Почему долг**: три источника правды (БД/модель, страницы, фильтры) — легко разъедутся, нет типовой
  валидации значений, новый статус легко забыть перевести.
- **Как закрыть**: завести backed-enum на домен (`ReportStatus`, `ModerationFlag`, `ModerationAction`,
  `WorldGenre`, `WorldVisibility`, `AiRequestStatus`, `CreditRefType`) с `toString(): string` и
  `getColor(): Color`; кастовать в Eloquent-моделях (`'status' => ReportStatus::class`); в ресурсах
  использовать штатный `MoonShine\UI\Fields\Enum::make(...)->attach(...)` — MoonShine сам отрисует
  label и badge (см. `vendor/moonshine/moonshine/src/UI/src/Fields/Enum.php`). Трейт удалить,
  опции фильтров строить из `Enum::cases()`.
- **Оценка**: ~0.5–1 день; закрывать по одному разделу, начиная с жалоб/модерации (самые нагруженные).
- **Тесты**: после перехода — существующие проверки русских подписей (`test_statuses_and_labels_render_in_russian`)
  должны остаться зелёными без правок.
