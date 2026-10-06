# TICKET-093 — CI/CD pipeline: lint, static, tests, coverage

```meta
Status: TODO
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
