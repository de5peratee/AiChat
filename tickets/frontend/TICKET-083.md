# TICKET-083 — frontend: жизненный цикл realtime, владение состоянием, singleton markdown

```meta
Status: DONE (2026-10-06, typecheck/lint/42 теста зелёные)
Sprint: 22
Depends: —
Skills: clean-code
Estimate: M
```

## Цель
Устранить утечки и рассогласование состояния на фронте.

## Проблема
- `MarkdownContent.vue:8-10` создаёт `MarkdownIt` и глобальный DOMPurify-hook на каждый экземпляр →
  рост числа хуков O(n) и лишние пересоздания.
- `realtime.ts:30-52` при смене чата не делает `echo.leave()` и перепривязывает `connected`-хендлеры →
  дубли ресинка; `disconnect()` не вызывается никогда.
- `ChatView.updateChat` дублирует `chat.updateChatSettings`.
- `RightPanel`/`MemoryDrawer` не следят за сменой `props.chat`/`summary`.
- `auth.clear()` не сбрасывает `entitlements` и не чистит chat/worlds/realtime.

## Объём
1. `MarkdownContent`: `md` и hook — на уровне модуля (синглтон).
2. `realtime`: leave старого канала, однократная привязка resync, вызов `disconnect()` при выходе.
3. `ChatView` — через actions стора; `watch` в `RightPanel`/`MemoryDrawer`.
4. `auth.clear()` — сброс подписок и связанных сторов.

## Acceptance Criteria
- [ ] Переключение чатов не плодит подписки и запросы.
- [ ] Выход очищает состояние пользователя.
- [ ] `npm run typecheck && npm run lint && npm test` зелёные.

## Risk
Низкий.

## Итог выполнения
- Дата: 2026-10-06.
- `MarkdownContent`: `MarkdownIt` и DOMPurify-hook — синглтоны уровня модуля (не O(n) хуков).
- `realtime`: смена чата делает `leave` старого канала и `unbind` прежнего resync; `setSummary` вместо
  прямого ковыряния state; `disconnect()` вызывается при выходе (dynamic import из `auth.clear`).
- `auth.clear()` сбрасывает `entitlements`/`loading` и закрывает realtime.
- `RightPanel`/`MemoryDrawer` синхронизируют локальные поля через `watch`.
- `ChatView.updateChat` делегирует в `chat.updateChatSettings` (единый путь + обновление списка).
- Проверки: `npm run typecheck && npm run lint && npm test` (42 passed).
- Follow-up: полный сброс chat/worlds-сторов при logout (data-bleed между сессиями) — см. TICKET-095.
