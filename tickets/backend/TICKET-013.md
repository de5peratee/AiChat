# TICKET-013 — Regenerate + auto-rename

```meta
Status: DONE (2026-10-05, тесты: 9 passed (ChatManage); всего chat-service 62)
Sprint: 2
Depends: TICKET-011, TICKET-012
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
«Перегенерировать ответ» (свайп-варианты), автоназвание, пины/архив, поиск по чатам.

## Объём
- `POST /messages/{assistantId}/regenerate` → новый вариант ответа (свайпы ←/→, паттерн ролевых фронтов):
  найти чат + историю ДО сообщения → новый `GenerateAiReply` (серверный `client_message_id`) → новое сообщение
  с тем же `parent_id`, `variant_index = max+1`; активным считается последний вариант, старые НЕ superseded
  (листаются стрелками), но в контекст builder'а (015) идёт только активный. Regenerate не последнего assistant → 422.
- `POST /chats/{id}/rename-auto` → дешёвый `LlmProvider::chatOnce` («дай название 3–5 слов», max_tokens 20, модель `AI_MODEL_CHEAP`) → update `title`. Фолбэк: первые 40 символов первого user-сообщения.
- Пины/архив (паттерн ChatGPT sidebar): `POST /chats/{id}/pin` ↔ unpin (`is_pinned`), `POST /chats/{id}/archive` ↔ unarchive;
  `GET /chats` по умолчанию скрывает архивные (`?archived=true` показывает), сортировка: pinned → `last_message_at DESC`.
- Поиск: `GET /chats/search?q=` (ILIKE по title своих чатов, лимит 20; FTS по содержимому — v2). Используется Ctrl+K-палитрой (019).
- **Перенос чата** (паттерн ST chat file management, см. RESEARCH.md §6): `GET /chats/{id}/export` → JSON
  (чат + сообщения с вариантами + pins + summary + snapshot-версия `export_version: 1`); `POST /chats/import {world_id, payload}`
  (валидация версии/схемы, создание нового чата-копии у себя; чужие export'ы импортируются только в миры, доступные юзеру).
- **Fork-from-message** (упрощённый ST branch): `POST /messages/{id}/fork` → новый чат в том же мире/персоне с копией истории
  до этого сообщения (включительно), title `"Форк: {старый title}"`, событие в ленте фронта «чат ответвлён».
- `GET /chats?world_id=` фильтр.
- Pest: regenerate создаёт вариант (`variant_index+1`, история нетронута, в контекст идёт активный); pin/archive меняют выдачу; search находит по подстроке.

## Acceptance Criteria
- [ ] Regenerate дважды → 3 варианта с `variant_index 0,1,2`, активный — последний; лента отдаёт активный + `variants_count=3`.
- [ ] Rename без LLM-ключа (Fake) всё равно даёт title.
- [ ] Pin поднимает чат вверх; архив скрыт из `GET /chats` без флага; `search?q=таверн` находит «Таверна у эльфа».
- [ ] Export → import даёт чат с тем же числом сообщений; битый payload → 422; fork-from-message копирует историю до точки (счётчик сверен).


## Итог выполнения
- Дата: 2026-10-05. 9 тестов ChatManageTest; всего chat-service 62.
- Что сделано: regenerate (вариант +1 при том же parent_id, не последний → 422); rename-auto (`LlmClient::rename` + фолбэк 40 символов); toggle pin/archive (список: pinned сверху, архив скрыт); `GET /chats/search` (ILIKE, 20); export/import (`export_version:1`, ремап parent_id, битый payload → 422); fork-from-message («Форк: …», копия до точки).
