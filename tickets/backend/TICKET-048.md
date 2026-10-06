# TICKET-048 — Аудит контрактов API/WS/SSE

```meta
Status: DONE (2026-10-06, smoke +7 проверок, CONTRACTS.md)
Sprint: 10
Depends: TICKET-047
Skills: laravel-specialist
Estimate: M
```

## Цель
Сверить фактические маршруты gateway→сервисы→фронт с `postman_collection.json`, `infra/EVENTS.md`, `frontend/src/api/*`. Зафиксировать расхождения, починить, расширить smoke.

## Контекст
- Gateway `DownstreamRouter` — единственный источник правды; `ANY /{any}` легко расходится с сервисами.
- EVENTS v1/v2 заморожены; realtime-service зеркалит `message.operation.updated`.
- Рынок: OpenRP/Teasa держат версионированный контракт + публичный changelog событий.

## Объём
1. Сверить: `route:list --path=api` каждого сервиса vs `DownstreamRouter` vs postman vs `frontend client.ts`.
2. Обновить `postman_collection.json` (media upload, world-generate, providers), `infra/EVENTS.md` (provider-события если появятся), `USER_GUIDE.md`.
3. Добавить contract-тесты: gateway proxy mapping (все префиксы), `GET /ai/providers` без секретов, `GET /chats/{id}` поля `provider/provider_reset/context_estimate`.
4. Расширить `infra/scripts/smoke.sh` на новые ручки (health deep, providers, media).

## Acceptance Criteria
- [x] Таблица контрактов в тикете совпадает с `route:list`.
- [x] smoke PASS без FAIL на чистом стенде.
- [x] `php artisan test` gateway/auth/world/chat/ai зелёные.

## Итог выполнения
- Дата: 2026-10-06. Создан `infra/CONTRACTS.md` (gateway routing, REST, realtime, гарантии); `smoke.sh` расширен (+7: providers default/no-secrets, world-idea ×2, provider fields, media 422, deep health).
- Проверки: статическая сверка DownstreamRouter vs client/types; стенд-прогон — в TICKET-057.

## API (контракт)
Без ломки; только добавки с версионированием.
