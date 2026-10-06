# TICKET-079 — gateway: request_id в логах, негативный кэш introspect, throttle health/deep

```meta
Status: DONE (2026-10-06, gateway 27 passed, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: S
```

## Цель
Привести gateway к заявленному контракту наблюдаемости и закрыть дешёвый DoS-вектор.

## Проблема
- `gateway/app/Http/Middleware/RequestId.php` документирует запись в лог-контекст, но только ставит
  заголовки: `X-Request-Id` не попадает в логи, ошибки не сопоставимы с запросом.
- `AuthIntrospect` кэширует только успех; невалидные токены/недоступный auth вызывают исходящий
  вызов на каждом запросе до применения throttle.
- `GET /health/deep` (`routes/web.php:18`) публичный, без throttle, веерно шлёт 4 запроса.

## Объём
1. `RequestId`: `Log::withContext(['request_id' => $id])`.
2. `AuthIntrospect`: короткий негативный кэш (например 2–5с) для невалидных токенов.
3. `routes/web.php`: `throttle:api` на `/health/deep`.
4. Тесты: лог-контекст/негативный кэш (через `Http::fake` — один вызов на два запроса).

## Acceptance Criteria
- [ ] Запросы с одним `X-Request-Id` содержат его в логах.
- [ ] Повторный невалидный токен не бьёт во второй сервис в пределах TTL.
- [ ] `/health/deep` ограничен throttle.
- [ ] gateway-сюита зелёная, `pint --test` чист.

## Risk
Низкий.

## Итог выполнения
- Дата: 2026-10-06.
- `RequestId` пишет `Log::withContext(['request_id' => ...])`.
- `AuthIntrospect` — негативный кэш 3с через `false`-сентинел (успех 30с).
- `GET /health/deep` под `throttle:api`.
- Тест `test_invalid_token_is_negatively_cached_between_requests` (один outbound на два запроса).
- Проверки: gateway 27 passed, `pint --test` ok.
