# TICKET-106 — frontend: выбор модели на чат

```meta
Status: DONE (2026-10-06, typecheck/lint/50 тестов зелёные)
Sprint: 33
Depends: TICKET-105
Skills: clean-code
Estimate: S
```

## Проблема
Провайдер выбирается в настройках чата, а модель — только глобально в «Настройках»
(`ui.defaultModel`). Менять модель под конкретный чат нельзя, хотя бэкенд это умеет
(`PATCH /chats/{id}` c `model` → `prompt_snapshot.params.model`).

## Объём
1. В `ChatSettingsDrawer` добавить выбор модели (из включённых провайдеров), сохранять через
   `updateChatSettings({ model })`.
2. Порядок моделей — cheap-first (как в пресете TICKET-105), чтобы дешёвые были сверху.
3. Подсказка про дешёвые/NSFW-модели.

## Acceptance Criteria
- [ ] В настройках чата можно выбрать модель; сохраняется и отражается в ответах.
- [ ] `typecheck/lint/test` зелёные.

## Risk
Низкий.

## Итог выполнения
- `ChatSettingsDrawer`: добавлен выбор модели (модели доступных провайдеров, cheap-first),
  сохраняется через `updateChatSettings({ model })` → `prompt_snapshot.params.model`.
- Подсказка про дешёвые NSFW/RP-модели. typecheck/lint/50 тестов зелёные.
- Доп. (TICKET-108): провайдер скрыт из селекта; показываем название модели + преимущество
  (`src/lib/modelCatalog.ts`), провайдер выводится на бэке из модели.
