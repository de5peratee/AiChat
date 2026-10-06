# TICKET-091 — Rate limiting и CORS для публичных ручек

```meta
Status: DONE (2026-10-06, тесты/analyse/pint зелёные)
Sprint: 27
Depends: —
Skills: laravel-specialist
Estimate: S
```

## Цель
Закрыть неограниченные публичные/дорогие ручки.

## Проблема
- `auth-service`: `POST /register` без throttle; personas/batch без лимита; нет `config/cors.php`
  (действует пермиссивный дефолт фреймворка).
- `chat-service`: `GET /shared/chats/{token}`, `regenerate`, `fork`, `import`, `rename-auto` без throttle.
- `gateway`: `/health/deep` (см. 079).

## Объём
1. Throttle на register, share, LLM-дорогие ручки.
2. Строгий `config/cors.php` в auth-service (как в gateway).

## Acceptance Criteria
- [ ] Регистрация и share ограничены; ошибка — честный 429 с `Retry-After`.
- [ ] CORS auth-service совпадает с gateway по политике.
- [ ] Тесты зелёные.

## Risk
Низкий.

## Итог выполнения
- Дата: 2026-10-06.
- auth: `POST /register` throttle 10/мин; personas-группа 60/мин; internal batch 120/мин.
- chat: `shared/chats/{token}` 60/мин; import 10/мин; rename-auto/regenerate/fork 20/мин.
- auth-service: добавлен строгий `config/cors.php` (единая политика с gateway).
- Проверки: auth 31/chat 102 passed, `composer analyse` 2/2 OK, pint PASS.
