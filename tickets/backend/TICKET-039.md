# TICKET-039 — Валидация миров: правила и русские сообщения

```meta
Status: DONE (2026-10-06, world 77 passed)
Sprint: 9
Depends: TICKET-005
Skills: —
Estimate: S
```

## Цель
Валидация полей мира должна быть корректной и понятной по-русски.

## Контекст (ресёрч)
- world-service не имел `lang/ru` → 422 приходил с английскими строками («The description field must be at least 10 characters»).
- `description` не имел верхней границы (в отличие от локаций/правил).

## Объём
1. `lang/ru/validation.php` с правилами и `attributes` для полей мира/персоны/локации/лора; кастомные подсказки по тегам.
2. `config/app.php`: локаль по умолчанию `ru`.
3. `StoreWorldRequest`/`UpdateWorldRequest`: `description` `max:5000`.
4. Тест загрузки аватара переведён на валидный PNG без GD (среда CLI без расширения gd).

## Acceptance Criteria
- [x] 422 по описанию/названию/тегам — на русском.
- [x] `pint --test` PASS; world 77 passed.

## Итог выполнения
- Дата: 2026-10-06. Русские сообщения подтверждены живыми запросами; world 77 passed.
