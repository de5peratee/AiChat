# TICKET-030 — Гибкая стратегия контекста/памяти + гарантия бюджета

```meta
Status: DONE (2026-10-06, тесты: chat 92 passed, +4)
Sprint: 6
Depends: —
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
В LLM уходит не весь диалог, а управляемая сборка: последние N сообщений + саммари + память мира (лор/пины/локация),
с жёстким бюджетом токенов и настройками по чату/тарифу.

## Контекст (ресёрч)
- `ChatContextBuilder` жёстко: `RECENT_LIMIT=15`, POV_GUARD, порядок snapshot → lore (≤3, 800 ток.) → pins → summary → 15 сообщений → nudge
  (`chat-service/app/Services/ChatContextBuilder.php:21-105`).
- `chat.settings` jsonb не читается; `{{history_summary}}`/`{{recent_history}}` в snapshot заморожены `'—'`;
  `context_estimate` на бэке не считается; оценка токенов — `ceil(len/4)`.

## Объём
1. Конфиг `chat-service/config/context.php` с дефолтами: `recent_limit=15`, `recent_limit_free=8`, `summary_enabled=true`,
   `lore_enabled=true`, `pins_enabled=true`, `max_context_tokens=6000`, `lore_max_tokens=800`, `reserve_tokens=400`.
2. `chat.settings.context` (jsonb) — валидируемая схема (`recent_limit 4..40`, булевы флаги, `max_context_tokens 1000..12000`);
   `PATCH /chats/{id}` принимает `context`; free-капы применяются на сервере (пересечение с entitlements, TICKET-031).
3. `ContextBuilder` → `ContextAssembler`:
   - слои: snapshot → lore (если включено) → pins (если включено) → summary (если включено) → окно последних N → nudge;
   - **бюджет**: считаем токены (пока `ceil(len/4)`, интерфейс `TokenEstimator`), при превышении режем по приоритету:
     самые старые сообщения → lore → pins → summary; system/последнее сообщение не режем;
   - гарантия «не весь диалог»: тест на 500 сообщений — в запрос уходит ≤ N последних, остальное через summary;
   - snapshot-плейсхолдеры `{{history_summary}}`/`{{recent_history}}` заполняются фактическими слоями (v2-snapshot, с обратной совместимостью version=1).
4. `GET /chats/{id}` отдаёт `context_estimate` (оценка текущей сборки) — фронт заменяет хардкод 8192.
5. Логи: в `ai_requests.meta`/описание — число слоёв и токенов (без содержимого).
6. Тесты: слои включаются/выключаются настройками; бюджет не превышается ни на одном кейсе; summary+lore+пины попадают в system;
   пустой summary не ломает; локация всегда последней; флаг `lore_enabled=false` исключает вызов lore-matches.

## Acceptance Criteria
- [ ] При 500+ сообщениях prompt ≤ `max_context_tokens` и без полного дампа диалога.
- [ ] Настройки чата меняют состав промпта и наблюдаемы в тестах.
- [ ] `context_estimate` отдаётся API и совпадает с сборкой (±10%).
- [ ] Старые чаты (snapshot v1) работают без миграции.
- [ ] `php artisan test` (chat) + `pint --test` зелёные.

## Follow-ups
- TICKET-031: free/pro капы на recent_limit/слои.

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: `config/context.php` (recent_limit 15/8, слои, max_context_tokens 6000); `Chat::contextSettings()` (дефолты + settings.context); PATCH чата принимает `context` (валидация диапазонов); `ChatContextBuilder` — слоистый (snapshot → guard → lore → pins → summary → окно N → nudge), lore не запрашивается при выключенном слое, жёсткий бюджет с урезанием (история → lore → pins → summary, последнее сообщение не режется); `estimate()` и `context_estimate` в `GET /chats/{id}`.
- Проверки: chat-service 92 passed (384 assertions, +4), pint ok; snapshot v1 совместим.
- Follow-ups: TICKET-031 — free/pro капы (recent_limit_free и т.д.); TICKET-032 — замена хардкода 8192 в UI.
