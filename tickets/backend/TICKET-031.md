# TICKET-031 — Free/Pro: матрица прав, единый источник, enforcement

```meta
Status: DONE (2026-10-06, тесты: auth 26, chat 93, world 75, ai 46, gateway 26)
Sprint: 7
Depends: TICKET-030
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Free и Pro реально различаются: лимиты и фичи описаны в одном месте (auth-service), передаются сервисам,
применяются на бэке; переход free↔pro мгновенно подхватывается.

## Контекст (ресёрч)
- Реализовано только: 50 сообщений/день free (`config/moderation.php:24`, `UsageService`), credits не блокируют.
- Free-3-мира — комментарий без реализации (`WorldPolicy.php:23-26`); план не форвардится gateway;
  сервисы тянут план через `AuthClient` (60 c кеш) или вообще не знают.

## Объём
1. auth-service: `config/plans.php` — единая матрица:
   `{free: {daily_messages:50, worlds:3, recent_context:8, providers:'default', custom_prompts:false, voice:true, pins:10},
     pro: {daily_messages:null, worlds:null, recent_context:15, providers:'all', custom_prompts:true, voice:true, pins:30}}`.
   `GET /me` и `GET /internal/users/{user}` отдают `entitlements` (по текущему плану); `GET /api/v1/me/entitlements` через gateway.
   Изменение плана админом — инвалидация кешей (уже есть `DELETE /internal/users/{id}/cache`; добавить purge gateway-introspect при смене плана).
2. Gateway: интроспект кеширует и форвардит `X-User-Plan`; `AuthIntrospect` возвращает `{id,is_admin,plan}`.
3. chat-service: `Entitlements`-сервис (из AuthClient, кеш 60 c):
   - дневной лимит сообщений (перенести из `moderation.php` в матрицу, сохранить 429 + Retry-After и текст);
   - `recent_context`/слои: free-капы пересекаются с настройками чата (TICKET-030);
   - провайдеры: free — только default (422 `PROVIDER_REQUIRES_PRO`), pro — любой enabled (TICKET-027);
   - лимит пинов (10/30) вместо 30 для всех;
   - кастомные prompt-шаблоны: создание/правка — только pro (422 `CUSTOM_PROMPTS_REQUIRES_PRO`).
4. world-service: лимит миров (free 3 активных) в `WorldPolicy::create` — по плану из `X-User-Plan` (fallback: HTTP в auth internal users),
   403/422 с понятным сообщением `WORLD_LIMIT_REACHED`.
5. ai-orchestrator: `ai_requests.user_id` (миграция) — атрибуция расходов по пользователю/плану (нужно для аналитики и Pro-обоснования).
6. Тесты: free упирается в лимит миров/пинов/провайдера/кастомных промптов; pro — нет; смена плана (сброс кеша) подхватывается
   в рамках одного запроса; `entitlements` в `/me` соответствуют матрице.

## API (контракт)
- `GET /api/v1/me/entitlements` → `{plan, limits:{daily_messages,worlds,recent_context,pins,providers,custom_prompts,voice}}`.
- Коды ошибок: `WORLD_LIMIT_REACHED`, `PROVIDER_REQUIRES_PRO`, `CUSTOM_PROMPTS_REQUIRES_PRO` (422), дневной лимит (429).

## Acceptance Criteria
- [ ] Одна матрица — все сервисы берут лимиты из неё; магические числа удалены.
- [ ] Free: 3 мира, 50 сообщений/день, 10 пинов, только дефолтный провайдер, без кастомных промптов.
- [ ] Pro: без этих ограничений; смена плана применяется ≤60 c (или мгновенно после админ-действия).
- [ ] `php artisan test` (auth, chat, world, ai, gateway) + `pint --test` зелёные.

## Follow-ups
- TICKET-032: UI плашки сравнения и апселла.

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: `config/plans.php` (единая матрица free/pro: сообщения, миры, контекст, пины, провайдеры, промпты, голос); auth отдаёт `entitlements` в `/me`, `/me/entitlements` и internal users; gateway форвардит `X-User-Plan`; chat-service `Entitlements` (daily limit в UsageService, кап recent_context в билдере, гейт провайдеров, лимит пинов); world-service — лимит миров (422 WORLD_LIMIT через validation) и Pro-гейт кастомных промптов; `ai_requests.user_id` для атрибуции.
- Проверки: auth 26, chat 93, world 75, ai 46, gateway 26 — все зелёные; pint ok; миграция ai_requests на dev — DONE.
- Follow-ups: TICKET-032 — UI плашки/лимитов; оплата — вне MVP.
