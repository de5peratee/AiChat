# TICKET-069 — Публичный профиль автора и витрина его миров

```meta
Status: DONE (2026-10-06, auth 29/world 80/gateway 26, pint, live)
Sprint: 18
Depends: TICKET-065
Skills: —
Estimate: S
```

## Цель
Дать возможность открыть профиль пользователя и увидеть его **публичные** миры.

## Объём
1. auth-service: `GET /v1/users/{user}` (auth:sanctum) → `PublicUserResource` (id, name,
   avatar_url, created_at) — **без** email/plan/is_admin.
2. world-service: `GET /v1/worlds?owner_id=X` — фильтр по автору; `visibleTo` уже ограничивает
   чужие выборки публичными (свои — все).
3. gateway: `users → auth` в `DownstreamRouter`.

## Acceptance Criteria
- [x] `GET /users/{id}` под токеном отдаёт только безопасные поля; без токена — 401.
- [x] `GET /worlds?owner_id=X` из-под чужого пользователя/гостя отдаёт только public.
- [x] auth/world/gateway тесты и pint зелёные.

## Итог выполнения
- Дата: 2026-10-06. `UserProfileController` + `PublicUserResource`; маршрут `/v1/users/{user}`;
  `WorldController::index` принимает `owner_id`; gateway-роутер знает `users`. Тесты +2 auth, +1 world.
