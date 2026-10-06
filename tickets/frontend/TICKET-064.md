# TICKET-064 — Порядок левого меню перетаскиванием

```meta
Status: SUPERSEDED (откат в TICKET-068 — drag&drop ломал клик по миру)
Sprint: 15
Depends: —
Skills: —
Estimate: M
```

## Цель
Чаты и миры в левом меню можно менять местами перетаскиванием; порядок сохраняется.

## Контекст
- Порядок сейчас жёсткий: закреплённые сверху, остальные по времени; миры — первые 6 каталога.
- Бэкенд-поля позиции нет — храним порядок локально (на пользователя), новые элементы
  добавляются в конец своей группы, удалённые исчезают из порядка.

## Объём
1. `lib/sidebarOrder.ts`: чистая `applyOrder(ids, items)` (порядок + хвост новинок) + spec.
2. `ui store`: `sidebarOrder {chats, worlds}` в localStorage, экшены `moveChat/drop`, `moveWorld`.
3. `AppSidebar`: `draggable` строки чатов/миров, drop-индикатор, `title` «Перетащите, чтобы
   изменить порядок»; pinned/recent — независимые группы; свёрнутый бар без DnD.
4. Мобильный drawer наследует то же поведение (HTML5 DnD — desktop; на тач — без реордера).

## Acceptance Criteria
- [x] Перетаскивание меняет порядок, после reload порядок тот же.
- [x] Закрепы/удаления/новые чаты не ломают порядок.
- [x] typecheck/lint/vitest зелёные (+spec порядка).

## Итог выполнения
- Дата: 2026-10-06. `lib/sidebarOrder.ts` (`applyOrder` + `reorderIds`, 5 тестов); `ui` store —
  `sidebarOrder {chats, worlds}` в localStorage (`aichat.sidebarOrder`) + `setChatOrder/setWorldOrder`;
  сайдбар: чаты и миры `draggable`, drop-подсветка, подсказка в заголовке. Новые элементы
  дописываются в конец, удалённые игнорируются. `typecheck/lint/vitest 45/build`.
