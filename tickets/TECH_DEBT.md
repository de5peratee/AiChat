# TECH DEBT — реестр технического долга

> Не блокирует функциональность; чинится отдельными коммитами, когда есть окно. Правила:
> добавляем сюда всё, что осознанно оставлено «на потом», с конкретным планом закрытия.
> Историю статусов ведём здесь, прогресс тикетов — в `_BOARD.md`.

| ID | Область | Приоритет | Статус |
|----|---------|-----------|--------|
| TD-001 | admin-service | medium | OPEN |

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
