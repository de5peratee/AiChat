# TICKET-095 — Cleanup: мёртвый код, зависимости, конфиги, ассеты

```meta
Status: TODO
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
