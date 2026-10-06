# TICKET-085 — frontend: строгие типы вместо кастов

```meta
Status: TODO
Sprint: 23
Depends: TICKET-083
Skills: clean-code
Estimate: M
```

## Цель
Убрать небезопасные `as`-касты, дополнив DTO реальными полями.

## Проблема
- `Chat.settings` отсутствует в `api/types.ts`, кастуется в `ChatSettingsDrawer.vue:41`.
- `realtime.ts:38,47` кастует payload операции к полному типу, хотя WS-событие шлёт меньше полей →
  `forkMessage` может получить `result === undefined`.
- `PromptSnapshot.source.template_id` — `unknown`, каст в `RightPanel.vue:24`.
- `client.ts:79,91` — инлайновые касты ошибок без общего `ApiError`.
- Желательно `noUncheckedIndexedAccess`.

## Объём
1. Дополнить DTO (`ChatSettings`, `MessageOperationEvent`, `ApiError`, `PromptSource`).
2. Убрать касты; включить `noUncheckedIndexedAccess` (с точечными правками).
3. `forkMessage` — всегда доверять REST-результату (WS — только сигнал).

## Acceptance Criteria
- [ ] `grep ' as '` в `src/` сокращён до обоснованных DOM-кастов.
- [ ] `npm run typecheck && npm run lint && npm test` зелёные.

## Risk
Низкий.
