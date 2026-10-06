# TICKET-091 — Rate limiting и CORS для публичных ручек

```meta
Status: TODO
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
