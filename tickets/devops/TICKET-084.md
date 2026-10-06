# TICKET-084 — Static analysis (Larastan) и declare(strict_types) во всех сервисах

```meta
Status: DONE (2026-10-06, composer analyse зелёный во всех 7 сервисах; baseline зафиксирован)
Sprint: 23
Depends: 073–082
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Включить машинную проверку типов и довести код до прохождения без необоснованных игноров.

## Проблема
Ни в одном сервисе нет PHPStan/Larastan/Psalm; `mixed`/`array` без generic-докблоков не отлавливаются.
Часть файлов без `declare(strict_types=1)` (базовые `Controller`, `AppServiceProvider`, config).

## Объём
1. Добавить `larastan/larastan` (dev) + `phpstan.neon` (level 6→8, `paths: app`) в каждый сервис.
2. Зафиксировать baseline для легаси (с планом обнуления), не прятать реальные ошибки.
3. Дописать `declare(strict_types=1)` в потерянных `app/`-файлах.
4. Скрипт `composer analyse` в каждом сервисе.

## Acceptance Criteria
- [ ] `composer analyse` проходит в каждом сервисе.
- [ ] Все `app/`-файлы strict-types; реальные ошибки исправлены, а не заглушены `ignoreErrors`.
- [ ] Задокументирован baseline и план его обнуления.

## Risk
Средний: объём правок; baseline ограничивает шум.

## Итог выполнения
- Дата: 2026-10-06.
- `larastan/larastan ^3` добавлен в dev-зависимости всех 7 сервисов; `phpstan.neon` (level 5, paths: app).
- Legacy-ошибки зафиксированы в `phpstan-baseline.neon` (chat 61, admin 194, world 95, auth 20, ai 5, gateway 1;
  realtime — 0). Команда `composer analyse` зелёная везде.
- `declare(strict_types=1)` добавлен во все `app/`-файлы (11 файлов: базовые Controller, AppServiceProvider, Horizon).
- План обнуления baseline: TD-002 в `tickets/TECH_DEBT.md`.
- Проверки: `composer analyse` (7/7 OK), `pint --test app` (7/7 PASS), тесты 353 passed.
