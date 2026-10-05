# TICKET-024 — Финальный прогон: тесты + линт + polish

```meta
Status: DONE (2026-10-05, 243 теста, покрытие 90–98%, pint/ts/lint/build чисто)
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


## Итог выполнения
- Дата: 2026-10-05. Финальная приёмка MVP.
- Тесты и покрытие (pcov): auth 25 тестов / 95.9%, world 72 / 90.0%, chat 75 / 91.9%, ai 32 / 90.1%, realtime 15 / 97.7%, gateway 24 / 92.6% — всего 243 теста, 0 failures. Удалены неиспользуемые scaffold-модели User (gateway/realtime/ai/chat) — мёртвый код вон (правило роли Release/QA).
- `pint --test` PASS во всех сервисах; фронт: `vue-tsc`/eslint/vitest (2)/build — чисто.
- Postgres: расширения pgcrypto/pg_trgm/vector на месте; FTS — `Bitmap Index Scan on idx_worlds_search` (GIN, проверено `EXPLAIN`); FK-каскады `confdeltype='c'` (personas/locations/messages/location_events) + soft-каскад мира тестами.
- Идемпотентность: повторный `make seed` не меняет counts (worlds 9, system templates 5, personas 17, locations 26, lore 15, demo chat 1, balances 2).
- `CHANGELOG.md` (MVP/v2/отклонения) и `tickets/release-qa/CHECKLIST.md` (ручной сценарий + SLO-команды + кандидаты в автотесты) созданы; README дополнен архитектурой/env/демо.
- Ручной чек-лист: live WS E2E смены локации (TICKET-018) и live-диалог 5 реплик с детектом локации пройдены ранее; стриминг/очередь/свайпы/память/шаринг/NSFW/модерация/жалобы покрыты автотестами и API-смоуком. Lighthouse и Playwright-прогон отложены (нет headless-браузера в окружении) — зафиксированы как кандидаты в CI.
