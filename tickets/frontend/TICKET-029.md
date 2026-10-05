# TICKET-029 — UI асинхронных операций: статусы, ретраи, события

```meta
Status: DONE (2026-10-06, vitest 19 passed, +3)
Sprint: 6
Depends: TICKET-028
Skills: —
Estimate: M
```

## Цель
Фронт показывает ход regenerate/fork/delete: pending-состояния, ошибки с «Повторить», без «слепых» setTimeout-поллингов.

## Контекст (ресёрч)
- `chat.regenerate` поллит вслепую 1.5/4 c (`stores/chat.ts:213-220`), timers не чистятся; fork/delete — fire-and-forget.
- Realtime-стор слушает `message.completed/location.changed/chat.summarized` (`stores/realtime.ts:30-49`).

## Объём
1. Realtime-стор: слушать `message.operation.updated`; прокидывать в chat-store (обновление/закрытие операции).
2. chat-store: `operations` map (operation_id → status), `regenerate/forkMessage/deleteMessage` возвращают operation и
   подписываются на статус; снятие оптимистичных сообщений по факту операции; fallback-поллинг операции каждые 3 c
   (максимум N попыток) на случай потери WS; очистка таймеров на unmount.
3. UI: индикаторы на сообщениях/тостах («Перегенерация…», «Форк создаётся…», «Удаление…»), failed → тост с кнопкой
   «Повторить» (повторный вызов с тем же operation_id безопасен); в `ChatMessage.vue` failed-состояние получает кнопку ретрая.
4. Убрать `setTimeout`-костыли, оставить единый путь через operation + WS.
5. Vitest: операции обновляются по WS; failed → retry вызывает store; delete/fork снимает pending по done.

## Acceptance Criteria
- [ ] Regenerate/fork/delete показывают pending и завершаются по событию (без мигания списка).
- [ ] Ошибка даёт понятный тост и «Повторить»; повтор не создаёт дубль (одна operation_id).
- [ ] Нет утечек таймеров (тест/ручная проверка при переключении чатов).
- [ ] `npm run typecheck && npm run lint && npm run test` зелёные.

## Follow-ups
- —

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: типы `MessageOperation`; chat-store — `operations`, `activeOperations`, `failedOperations`, `applyOperationUpdate` (done → refetch сообщений/списка), `waitForOperation` (WS + polling каждые 2 c, лимит 12), `retryOperation`, `clearOperationTimers`; regenerate/delete/fork шлют `operation_id` (uuid) и ждут статус; fork возвращает id созданного чата; realtime-стор слушает `message.operation.updated`; в ChatView — баннеры «Перегенерация/Форк/Удаление…» и failed с кнопкой «Повторить»; таймеры чистятся на unmount.
- Проверки: `npm run typecheck`, `npm run lint`, `npm run test` (19 passed, +3) — зелёные.
- Follow-ups: —
