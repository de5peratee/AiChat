# TICKET-024 — Финальный прогон: тесты + линт + polish

```meta
Status: TODO
Sprint: 4
Depends: all (001-023)
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Релиз-готовность MVP: всё зелёное на чистой машине.

## Объём
- Backend: `php artisan test --coverage` >85% по каждому сервису (добить недостающие Pest-тесты, `LlmProviderFake` везде, без сети), `./vendor/bin/pint --test` чист, `migrate:fresh --seed` идемпотентен (повторный seed не дублирует системные шаблоны/админа).
- Frontend: `vue-tsc --noEmit`, `eslint`, пустые/ошибочные состояния (404 мира, обрыв WS-реконнект с ресинком, `failed`-повтор), `npm run build` в Nginx-образе.
- Postgres-проверка: расширения `pgcrypto/pg_trgm/vector` на месте, `search_tsv` GIN работает (`EXPLAIN` использует индекс), FK-каскады (удаление мира чистит personas/locations; удаление чата — messages/events).
- `/health` всех сервисов + README-бейджи + CHANGELOG.md (что в MVP, что в v2).
- Ручной чек-лист MVP: регистрация → визард мира → чат 5 сообщений → автосмена локации видна → regenerate → fork/share → NSFW-gate.

## Acceptance Criteria
- [ ] На чистой машине `compose up + migrate:fresh --seed + test` — всё зелёное, демо-чат открывается.
- [ ] Покрытие backend >85%, линт чист везде, CHANGELOG написан.
- [ ] Ручной чек-лист пройден (отметить в итоге тикета по пунктам).

## Итог выполнения
_Заполняет ИИ при закрытии (см. AI_WORKFLOW.md §6)._
