# TICKET-077 — chat: обход модерации, mass-assignment settings и дневного лимита

```meta
Status: DONE (2026-10-06, chat 101 passed, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: M
```

## Цель
Закрыть три независимых обхода бизнес-правил в chat-service.

## Проблема
1. **Модерация при редактировании.** `MessageService::send` вызывает `ModerationService`, а
   `MessageService::edit` (`app/Services/MessageService.php:73-97`) — нет: можно опубликовать безобидный
   текст, затем отредактировать в запрещённый.
2. **Mass-assignment `settings`.** `ChatService::update` (`app/Services/ChatService.php:101`) наливает
   `settings` из запроса напрямую; `UpdateChatRequest` принимает произвольный массив. Так обходятся
   `applyProvider` (проверка существования + Pro) и валидация `context`.
3. **Дневной лимит.** `UsageService::usage` (`app/Services/UsageService.php:24`) считает только
   не-удалённые сообщения (глобальный SoftDeletes), поэтому удаление своих сообщений снижает `used` и
   обходит Free-лимит.

## Объём
1. `MessageService::edit` — прогонять контент через `ModerationService` до сохранения.
2. `ChatService::update` — белый список ключей `settings` (`provider`, `context`), остальные отбрасывать;
   применять через `applyProvider`/`applyContext`.
3. `UsageService::usage` — `Message::withTrashed()`.
4. Тесты на каждый из трёх кейсов.

## Acceptance Criteria
- [ ] Правка в заблокированный контент отклоняется так же, как отправка.
- [ ] `settings` с произвольными ключами не влияет на провайдера/контекст/лимиты.
- [ ] Удаление сообщений не уменьшает дневной `used`.
- [ ] chat-сюита зелёная, `pint --test` чист.

## Risk
Средний: затрагивает ядро чата; покрываем тестами до изменения поведения.

## Итог выполнения
- Дата: 2026-10-06.
- `MessageService::edit` прогоняет контент через `ModerationService` до supersede-ветки.
- `ChatService::mergeSettings` — белый список `provider`/`context` (top-level или внутри `settings`),
  произвольные ключи отбрасываются; `Chat::sanitizeSettings` применён и в import.
- `UsageService::usage` — `Message::withTrashed()`.
- Тесты: `test_edit_with_blocked_content_is_rejected_and_keeps_branch`,
  `test_deleted_messages_still_count_toward_daily_limit`, `test_arbitrary_settings_keys_are_ignored`,
  `test_provider_inside_settings_is_still_validated`.
- Проверки: chat 101 passed, `pint --test` ok.
