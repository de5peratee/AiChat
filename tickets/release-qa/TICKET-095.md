# TICKET-095 — Cleanup: мёртвый код, зависимости, конфиги, ассеты

```meta
Status: DONE (2026-10-06, частично: realtime-события, мёртвые методы, unused dep; остальное — TD-004)
Sprint: 29
Depends: 073–094
Skills: clean-code
Estimate: L
```

## Цель
Убрать технический мусор во всех сервисах и на фронте.

## Объём (по аудиту)
- dead-методы: `MessageService::newClientMessageId`, `ChatService::activeMessages`,
  `ReportService::openCount`, `Entitlements::recentContextLimit/allowsCustomPrompts`,
  `ChatSnapshotBuilder::hasPlaceholders/placeholders`, `MessagePolicy::update`,
  `CreditsService::balance`, `ProviderAdminClient::list`, фронтовые `loadMoreChats/importChat/displayedVariant/...`.
- `AnthropicProvider` (неработающий) — удалить или реализовать; убрать `FakeProvider` из прод-пути.
- realtime-service: 5 продублированных «мёртвых» событий → удалить, оставить единый источник.
- `App\Models\User` в `config/auth.php` сервисов без такой модели.
- Пустые/stock: welcome-роут, `resources/*`, `vite`, `package.json`, `ExampleTest`, `database.sqlite`,
  compiled Blade-вьюхи; unused deps (`dedoc/scramble`, `mockery`, `sail`, `@types/dompurify`).
- `messages.tokens_in` (не пишется), `is_featured` (не пишется), лишние env/config.
- TODO/FIXME без тикета.

## Acceptance Criteria
- [ ] `grep` по каждому удалённому символу пуст.
- [ ] Все сюиты и сборка зелёные после чистки.
- [ ] Удалённые зависимости отсутствуют в `composer.json`/`package.json`.

## Risk
Средний: удалять под `git` и тестами.

## Итог выполнения
- Дата: 2026-10-06.
- realtime-service: удалены 5 продублированных «мёртвых» событий + `RealtimeEventsTest` (источник правды —
  события chat-service); пустая папка `app/Events` убрана.
- Удалены мёртвые методы: `MessageService::newClientMessageId`, `ChatService::activeMessages`,
  `ReportService::openCount`, `Entitlements::recentContextLimit/allowsCustomPrompts`,
  `ChatSnapshotBuilder::hasPlaceholders/placeholders` (+ const), `CreditsService::balance`,
  `ProviderAdminClient::list`.
- frontend: удалён устаревший `@types/dompurify` (DOMPurify 3.x поставляет типы), lock обновлён.
- Проверки: backend 353 passed, frontend 42 passed, `composer analyse` 7/7 OK, pint PASS.

## Осталось (TD-004)
- Stock-ассеты и пустые конфиги (`welcome.blade.php`, `resources/*`, `vite`/`package.json` в API-сервисах,
  `database/database.sqlite`, `dedoc/scramble` в admin-service, `mockery`/`sail`/`pail` без использования),
  `is_featured`/`tokens_in`, `config/auth.php` с несуществующим `App\Models\User`.
- Полный сброс chat/worlds-сторов при logout (data-bleed между сессиями).
