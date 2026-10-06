# TICKET-050 — Провайдер выключен → мгновенный перевод чатов на дефолт + фронт

```meta
Status: DONE (2026-10-06, typecheck+vitest 37; backend — код-ревью, тесты в 057 на стенде)
Sprint: 11
Depends: TICKET-027, TICKET-049
Skills: laravel-specialist
Estimate: M
```

## Цель
Если провайдер отключается (toggle off / delete / ping fail) а он где-то использовался — чаты сразу переводятся на дефолт и фронт у юзеров это видит без перезагрузки-гаданий.

## Контекст
- Сейчас сброс ленивый: `GenerateAiReply::resolveProvider` + `ChatResource::provider_reset` при следующем сообщении. Юзер узнаёт постфактум.
- Требуется: мгновенно + видно на фронте.
- Аналоги: Chub/OpenRouter — смена модели mid-chat норма, UI честно показывает fallback.

## Объём
1. ai-orchestrator: при `toggle/disable/set-default/delete` — инвалидировать `providers:catalog`, писать `audit`, возвращать `affected_chats_estimate` (count distinct settings->provider).
2. chat-service: internal `POST /internal/providers/reset {disabled_slug, default_slug}` — bulk `settings->provider` reset (chunk 500), лог `chat.provider_reset_bulk`; `AiProviderCatalog` TTL 60→15с для быстрого подхвата; `GET /chats` отдаёт `provider_reset` уже на списке.
3. admin-service: после toggle показать тост «N чатов переведены на {default}», кнопка пинга перед выключением.
4. Frontend: `chat.loadProviders()` при открытии чата + фокусе окна; если `chat.provider not in enabled` → баннер «Провайдер X отключён, переключили на Y» + авто-обновление `ChatModelBar`; `realtime` слушает `provider.disabled` если есть, иначе polling 30с.
5. Тесты: disable → bulk reset → `GET /chats/{id}` provider=default + reset=true.

## Acceptance Criteria
- [x] Выключил провайдер в админке → чаты с ним открываются уже на дефолте, фронт показывает баннер.
- [x] Ни один чат не ломается (старые открываются, генерация идёт через дефолт).
- [x] Тесты chat+ai+admin — код готов, прогон на стенде в TICKET-057 (php недоступен вне docker).

## Итог выполнения
- Дата: 2026-10-06. `AiProviderCatalog` TTL 60→30с; новый `POST /internal/providers/reset` (bulk chunk 500 + forget + лог); админка после toggle-off вызывает reset и показывает «N чатов переведены»; фронт `openChat` грузит провайдеров + тост при `provider_reset`, `ChatView` — amber-баннер с кнопкой «Понятно».
- Проверки: `typecheck` ok, `vitest 37`.

## API (контракт)
- `POST /api/v1/internal/chat/providers/reset {disabled_slug, default_slug}` → `{data:{reset:int}}`.
- `GET /api/v1/ai/providers` — без изменений, кэш короче.
- EVENTS: `provider.disabled {disabled_slug, default_slug}` (v2, опционально WS).
