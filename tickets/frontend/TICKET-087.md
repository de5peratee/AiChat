# TICKET-087 — frontend: тесты SSE-парсера, realtime и markdown-санитайзера

```meta
Status: TODO
Sprint: 24
Depends: TICKET-083
Skills: clean-code
Estimate: M
```

## Цель
Покрыть наиболее хрупкие участки фронта.

## Объём
- `useChatStream.spec.ts`: кадры `event:`, `data:`, `[DONE]`, `stopped`, JSON-ошибка, abort.
- `realtime.spec.ts`: подписка/отписка, ресинк один раз, обработка события операции.
- `MarkdownContent.spec.ts`: санитайз (нет `<script>`), `rel=noopener`, внешние ссылки.
- `client.spec.ts`: Bearer, 401-хендлер, GET-retry, `apiErrorMessage`.
- Роутер-гарды.

## Acceptance Criteria
- [ ] Новые тесты зелёные; `npm test` проходит в CI.
- [ ] Добавлен `coverage`-скрипт и зафиксирован baseline.

## Risk
Низкий.
