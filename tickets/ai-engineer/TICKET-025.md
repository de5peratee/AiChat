# TICKET-025 — Provider Registry: реестр LLM-провайдеров, драйверы, ping

```meta
Status: DONE (2026-10-06, тесты: ai-orchestrator 43 passed, +11 новых)
Sprint: 5
Depends: —
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Уйти от env-единственного `AI_PROVIDER`: реестр провайдеров в БД с токенами (encrypted), моделями,
включением/выключением, дефолтом и ping'ом. Гарантия контракта — драйверы + контрактные тесты.

## Контекст (ресёрч)
- Сейчас провайдер жёстко выбирается фабрикой из env: `ai-orchestrator/config/ai.php:10-19`,
  `app/Llm/LlmProviderFactory.php:12-21`, binding в `AppServiceProvider.php:14-22`.
- Anthropic — заглушка (`app/Llm/AnthropicProvider.php:23-31`), OpenRouter/OpenCode = OpenAI-совместимые.
- Таблицы провайдеров нет; ping'а нет; секреты у сервисов шифруются своим APP_KEY (кросс-сервисный Crypt невозможен).

## Объём
1. Миграция `llm_providers` (ai_db, ai-orchestrator):
   `id, slug(40) unique, name(80), driver(40), base_url(255) null, api_key_encrypted text null,
   models jsonb default '[]', default_model(60) null, is_enabled bool default false, is_default bool default false,
   timeout smallint default 60, meta jsonb default '{}', timestamps` + CHECK driver + индекс `(is_enabled, is_default)`.
2. Модель `App\Models\LlmProvider`: casts `api_key` => `encrypted`, `models`/`meta` => array, `$hidden=['api_key']`,
   `has_api_key` accessor. Корректный сидер: `openai`, `openrouter` (https://openrouter.ai/api/v1),
   `opencode` (OpenAI-совместимый base_url из настроек, ping проверяет), `fake` (dev/test, enabled).
3. `App\Llm\ProviderRegistry`: `enabled()`, `default()`, `findBySlug()`, `resolve(?string $slug)` (enabled + fallback
   на default), кеш `providers:enabled` 60 c + `flush()`; наружу — только безопасные поля.
4. Драйверы: `openai`, `openai_compatible` → `OpenAiProvider` (base_url/ключ/таймаут из записи), `fake` → `FakeProvider`.
   Неизвестный/нереализованный драйвер нельзя создать/включить (валидация `Rule::in` по списку зарегистрированных).
   `LlmProviderFactory::create(?string $slug = null)` — из реестра, с BC-фолбэком на env-конфиг, если реестр пуст (тесты).
5. Внутренний admin-API (internal.token) в ai-orchestrator:
   - `GET /api/v1/internal/admin/providers` (без секретов, `has_api_key`);
   - `POST /api/v1/internal/admin/providers` (create), `PATCH .../{provider}`, `DELETE .../{provider}`;
   - `POST .../{provider}/toggle` (нельзя выключить default), `POST .../{provider}/set-default` (включённый и только один);
   - `POST .../{provider}/ping` → `{ok, latency_ms, model, error?}`, короткий таймаут (10 c), `max_tokens=4`;
   - `POST /api/v1/internal/admin/providers/cache/clear` (на случай ручных правок).
   Правила: нельзя удалить/выключить default; slug/driver иммутабельны после создания (PATCH только name/base_url/api_key/models/default_model/is_enabled); пустой `api_key` в PATCH = не менять.
6. Контракт: `ProviderContract` тест-сьют, где для каждого драйвера Http::fake проверяет URL, заголовок Authorization,
   тело (model/messages/stream), и что ошибка провайдера даёт типизированное исключение (без утечки ключа в сообщение).

## API (контракт)
См. п.5. Секреты никогда не возвращаются в ответах (только `has_api_key`).

## Acceptance Criteria
- [ ] Реестр пустой → работает env-фолбэк; реестр с default+enabled → фабрика берёт из БД.
- [ ] Токен хранится зашифрованным (`Crypt`-cast), в ответах API и логах его нет.
- [ ] Выключение default запрещено (422), set-default атомарен (ровно один default).
- [ ] Ping Fake-провайдера ok; ping с недоступным URL → `ok=false` + человекочитаемая ошибка, без секрета.
- [ ] Мутации реестра инвалидируют кеш; контрактные тесты проходят для каждого драйвера.
- [ ] `php artisan test` + `pint --test` зелёные.

## Follow-ups
- TICKET-027: per-request выбор провайдера и сброс на дефолт при выключении.
- TICKET-026: раздел MoonShine для управления реестром (через этот API).

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: миграция `llm_providers` (CHECK по драйверам, индекс enabled/default); модель с encrypted-токеном и `has_api_key`; `ProviderRegistry` (кеш каталога 60 c, фолбэк-резолв на дефолт, защита от отсутствия таблицы); фабрика провайдеров переведена на реестр с env-фолбэком; драйверы `openai|openai_compatible|ollama|fake` (OpenAiProvider принимает имя-slug для логов); `ProviderPingService`; internal admin-API CRUD/toggle/set-default/ping/cache-clear; сидер openai/openrouter/opencode (выключены) + fake (dev default), повторный seed не сбрасывает флаги; контрактный тест-сьют драйверов.
- Проверки: `php artisan test` (43 passed, 149 assertions), `pint --test` — ok; живой прогон: migrate + seed + `GET /internal/admin/providers` (секретов нет), `ping` fake → `{ok:true,latency_ms:1}`.
- Follow-ups: TICKET-026 (раздел бекофиса), TICKET-027 (per-request выбор и сброс на дефолт).
