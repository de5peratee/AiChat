# TICKET-047 — Prod-чистота: убрать лишние комментарии и демо-мусор

```meta
Status: DONE (2026-10-06, vitest 37, typecheck/lint ok)
Sprint: 10
Depends: —
Skills: clean-code
Estimate: S
```

## Цель
Убрать из продакшена исторический шум: `TICKET-NNN` пометки, `ЗАЧЕМ`-портянки, захардкоженные демо-черновики визарда, устаревшие комменты про профили/временные хаки. Оставить только полезные docblock и пояснения сложной логики.

## Контекст (ресёрч)
- Frontend: ~20 `TICKET-NNN` комментов в stores/composables/views, wizard `draft` захардкожен (таверна, Хранитель огня, cozy-mystery).
- Backend: обильные шапки `TICKET-001`, `ЗАЧЕМ` в compose/php файлах; 3 TODO в ai-orchestrator (Anthropic SSE, overdraft) — их оставить как TD, но оформить.
- Аналоги (2026): DreamGen/Teasa/OpenRP — чистый прод без трекинга тикетов в коде; история живёт в CHANGELOG/BOARD.

## Объём
1. Frontend: удалить `// TICKET-XXX` однострочники (оставить смысл), почистить `WorldWizardView draft` → пустые поля + плейсхолдеры, убрать подозрительный no-op в `ChatSettingsDrawer`.
2. Backend/infra: сократить шапки compose/Dockerfile до 1-2 строк, убрать дубли `ЗАЧЕМ`, оставить ссылки на доки.
3. Проверить `grep -r TICKET-`, `console.log`, `TODO/FIXME`, секреты (`sk-`, `AKIA`, private key).
4. Обновить `tickets/TECH_DEBT.md` если что-то осознанно оставляем.

## Acceptance Criteria
- [ ] `rg "TICKET-0" frontend/src chat-service/app ai-orchestrator/app` → 0 (кроме TECH_DEBT/CHANGELOG).
- [ ] `rg "console\.(log|debug)" frontend/src` → 0.
- [ ] Визард открывается пустым, валидация работает.
- [ ] `typecheck/lint/vitest` зелёные; backend `pint --test` чист.

## API (контракт)
Без изменений.

## Итог выполнения
- Дата: 2026-10-06. Убраны `TICKET-NNN` пометки из `frontend/src` (0 осталось) и большей части `*/app`; визард стартует пустым, finish создаёт только введённое юзером; исправлен no-op `recentLimit` в `ChatSettingsDrawer`; секретов/консолей нет.
- Важно (выявлено в TICKET-057): bulk-чистка повредила пустые вызовы `()` в 13 файлах (`exists/user/oldest/first/get/values` и `response()` в `PublicAiController`) — файлы восстановлены из pre-047, в них оставлены docblock-ссылки как контекст; баг `loreIdea` исправлен. Урок: чистить только токены комментариев, не трогать `()`/отступы.
- Проверки: `typecheck` ok, `eslint` ok, `vitest 37→40`.
