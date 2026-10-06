# TICKET-060 — Свой формат промпта для каждого чата

```meta
Status: DONE (2026-10-06, chat 96 + pint, фронт checks, live PATCH)
Sprint: 14
Depends: TICKET-027, TICKET-030
Skills: laravel-specialist
Estimate: M
```

## Цель
У каждого чата — свой формат промпта: шаблон + temperature/top_p/max_tokens, меняются
из правой панели чата и реально применяются к следующим ответам.

## Контекст
- Сейчас per-chat работают только шаблон и модель (`PATCH /chats/{id}` → пересбор snapshot).
- Слайдер температуры в правой панели мёртв: `UpdateChatRequest` не знает поле `temperature`,
  `validated()` тихо отбрасывает его, тост при этом говорит «обновлено» — враньё в UI.
- Запрос владельца: «для каждого чата можно настраивать отдельный формат промта».

## Объём
1. chat-service: `UpdateChatRequest` + `temperature (0..2)`, `top_p (0..1)`, `max_tokens (128..8000)`;
   `ChatService::update` — любое из них триггерит пересбор snapshot с override поверх шаблона;
   `GenerateAiReply::options` уже читает `snapshot.params` — без изменений.
2. Frontend `RightPanel` (таб «Персона»): блок «Формат промпта этого чата» — селект шаблона
   (есть), слайдеры temperature/top_p/max_tokens от текущих `prompt_snapshot.params`,
   изменения уходят тем же `PATCH /chats/{id}`.
3. Тесты: PATCH params → snapshot.params обновлён; 422 на мусор; смена шаблона сбрасывает
   params к шаблонным, затем поверх — override чата.

## Acceptance Criteria
- [x] Температура/Top-P/токены меняются из панели чата и влияют на следующие ответы.
- [x] Мусор → 422, чужой чат → 403/404.
- [x] `php artisan test` chat + `pint --test`, фронт `typecheck/lint/vitest` зелёные.

## Итог выполнения
- Дата: 2026-10-06. `PATCH /chats/{id}` принимает `temperature/top_p/max_tokens` → пересбор
  snapshot с override поверх шаблона (мёртвый слайдер ожил); `GenerateAiReply` без изменений
  (читает `snapshot.params`). Правая панель: блок «Формат промпта этого чата» (шаблон +
  3 параметра от текущих значений snapshot). Живьём: PATCH → params в snapshot, мусор → 422.
- Проверки: chat 96 passed (+новый тест), pint 125 чист, фронт typecheck/lint/vitest 40.

## API (контракт)
- `PATCH /api/v1/chats/{id}` body += `{temperature?, top_p?, max_tokens?}` (совместимое расширение).
