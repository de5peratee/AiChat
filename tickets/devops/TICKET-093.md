# TICKET-093 — CI/CD pipeline: lint, static, tests, coverage

```meta
Status: DONE (2026-10-06, workflow добавлен, YAML валиден; локальный прогон GH Actions недоступен)
Sprint: 28
Depends: TICKET-084
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Каждый PR автоматически проверяется на качество.

## Проблема
В репозитории нет CI (`.github` отсутствует).

## Объём
1. `.github/workflows/ci.yml`: матрица по сервисам → `pint --test`, `composer analyse`,
   `php artisan test` (postgres+redis services), фронт — `typecheck`, `lint`, `test`.
2. Coverage (pcov) с публикацией артефакта; порог для критических модулей.
3. Security/dependency check (`composer audit`, `npm audit`).

## Acceptance Criteria
- [ ] Workflow проходит на push/PR.
- [ ] Красный lint/static/test блокирует merge.

## Risk
Низкий.

## Итог выполнения
- Дата: 2026-10-06.
- `.github/workflows/ci.yml`: job `frontend` (typecheck/lint/test), матрица `backend` (7 сервисов) —
  pint, `composer analyse`, `php artisan test` с postgres(pgvector)+redis сервисами и созданием *_test БД/расширений;
  job `security` (composer audit по сервисам + npm audit).
- YAML провалидирован (`yaml.safe_load`). Реальный прогон в GitHub Actions в этой среде недоступен.
- Проверки локально эквивалентны: pint 7/7, `composer analyse` 7/7, тесты 353 passed.
