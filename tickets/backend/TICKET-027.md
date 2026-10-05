# TICKET-027 — Выбор провайдера пользователем + сброс на дефолт

```meta
Status: DONE (2026-10-06, тесты: ai 45, chat 83, gateway 26)
Sprint: 5
Depends: TICKET-025
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
`GET /ai/providers` для фронта (только включённые), выбор провайдера на чат, передача в LLM-пайплайн,
жёсткая гарантия: выключенный провайдер нельзя использовать — выбор сбрасывается на дефолтный.

## Контекст (ресёрч)
- `InternalLlmController::validatePayload` не принимает `provider`; провайдер фиксирован DI.
- Чат хранит `settings` jsonb и `prompt_snapshot.params.model` (`UpdateChatRequest.php:19-26`, `ChatService::update:75-88`).
- Gateway не форвардит план; chat-service читает план через `AuthClient` (60 c кеш). Fallback в ai-orchestrator — только модель в рамках одного провайдера.

## Объём
1. ai-orchestrator: `GET /api/v1/internal/providers/available` (без секретов: slug, name, models, default_model, is_default)
   и приём `provider` в payload LLM-эндпоинтов; `LlmService` резолвит провайдера по slug через реестр с фолбэком на дефолт.
2. Gateway: `GET /api/v1/ai/providers` (auth.introspect → ai-orchestrator, кеш 30 c) — публичный список для фронта.
3. chat-service:
   - `PATCH /chats/{id}` принимает `provider` (slug), валидирует по списку включённых (кеш 60 c), пишет в `chat.settings.provider`;
   - при отправке/перегенерации provider берётся из `settings.provider` → передаётся в `LlmClient` payload;
   - **гарантия сброса**: если сохранённый provider больше не включён (или удалён), перед отправкой чат сбрасывается
     на дефолтный, ответ LLM помечается `fallback`, в `GET /chats/{id}` приходит `provider_reset: true` (для тоста);
   - free: доступен только дефолтный провайдер (422 `PROVIDER_REQUIRES_PRO`, если выбран другой) — интерфейс гейтит по entitlements (TICKET-031).
4. `GET /chats/{id}` и `GET /chats` отдают `provider` (эффективный) и список доступных через `GET /ai/providers`.
5. Тесты: PATCH валиден/невалиден; выключение провайдера → сброс на дефолт при следующем сообщении (Http::fake ai-orchestrator);
   payload в LLM содержит provider; free не может выбрать не-дефолтный; кеш списка инвалидируется при toggle (internal endpoint).

## API (контракт)
- `GET /api/v1/ai/providers` → `{data:[{slug,name,models,default_model,is_default}]}`.
- `PATCH /api/v1/chats/{id}` body: `{provider}`.
- `GET /api/v1/chats/{id}` → `data.provider`, `data.provider_reset`.

## Acceptance Criteria
- [ ] Фронт видит только включённые провайдеры; дефолтный помечен.
- [ ] Выбор сохраняется на чат и реально уходит в запрос к LLM.
- [ ] Провайдер выключили в бекофисе → следующий запрос идёт через дефолт, UI получает флаг сброса.
- [ ] Удалённый провайдер не ломает чат (дефолт), старые чаты открываются.
- [ ] `php artisan test` (chat, ai, gateway) + `pint --test` зелёные.

## Follow-ups
- TICKET-031: гейтинг провайдеров по плану (free/pro).

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: `GET /internal/providers/available` + публичный `GET /ai/providers` (только включённые, без секретов); `provider` в payload LLM-ручек и `LlmService::withProvider` с фолбэком на дефолт; chat-service: `AiProviderCatalog` (кеш 60 c), `PATCH /chats/{id}` принимает `provider` (422 для недоступного) и хранит в `settings.provider`; генерация передаёт slug в LLM; выключенный провайдер сбрасывается на дефолт перед генерацией; `ChatResource` отдаёт `provider` (эффективный) и `provider_reset`.
- Проверки: ai-orchestrator 45 passed, chat-service 83 passed, gateway 26 passed, pint ok; живой прогон: gateway `GET /api/v1/ai/providers` → только enabled fake.
- Follow-ups: TICKET-031 — гейтинг выбора провайдера по плану; селектор в UI — TICKET-035.
