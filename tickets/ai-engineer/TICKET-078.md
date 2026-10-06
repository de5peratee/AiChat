# TICKET-078 — ai: null-поля провайдера, переполнение колонки, SSRF base_url

```meta
Status: DONE (2026-10-06, ai 49 passed, migrate ок, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: M
```

## Цель
Сделать админ-API провайдеров устойчивым и безопасным.

## Проблема
- `InternalAdminProviderController.php:93` — `array_values(null)` при `"models": null` → 500.
- `:95` — `(int) null === 0` → `->timeout(0)` = бесконечный таймаут LLM-запроса.
- `:96` — `is_enabled: null` молча выключает провайдера.
- `ai_requests.provider` — `varchar(20)`, а `llm_providers.slug` до 40 символов → `value too long`.
- `base_url` валидируется только `url` → SSRF (`file://`, приватные IP, metadata).

## Объём
1. `models`/`timeout`/`is_enabled` — не перетирать при `null`; `timeout` ограничить диапазоном.
2. Миграция: расширить `ai_requests.provider` (до 60) либо ограничить slug 20 — согласовать, выбран один.
3. `assertBaseUrl`: allowlist схем `http/https` + запрет private/link-local/loopback/metadata адресов.
4. Тесты на каждый кейс.

## Acceptance Criteria
- [ ] `models:null`/`timeout:null`/`is_enabled:null` не ломают запись.
- [ ] slug длиной 40 не роняет запись `ai_requests`.
- [ ] `base_url` с приватным хостом/небезопасной схемой отклоняется.
- [ ] ai-сюита зелёная, `pint --test` чист.

## Risk
Средний: миграция колонки; откат простой (varchar шире).

## Итог выполнения
- Дата: 2026-10-06.
- `update`: `models/timeout/is_enabled: null` больше не перетирают значения; null-проверки в инвариантах дефолта.
- SSRF: `assertBaseUrl` — allowlist схем http/https + запрет loopback/link-local/private/reserved и `*.local/*.internal`.
- Миграция `2026_10_06_000003_widen_ai_requests_provider` расширяет `provider` до 60 (slug до 40).
- Тесты: `test_update_with_null_fields_preserves_values`, `test_base_url_rejects_private_and_non_http_hosts`,
  `test_long_provider_slug_is_loggable_in_ai_requests`.
- Проверки: ai 49 passed, `migrate --force` (dev ai_db) ок, `pint --test` ok.
