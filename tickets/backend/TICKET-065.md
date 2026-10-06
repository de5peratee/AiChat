# TICKET-065 — Создатель мира в API

```meta
Status: DONE (2026-10-06, auth 27 + world 79 + pint + live + smoke 72/72)
Sprint: 16
Depends: TICKET-005, TICKET-050
Skills: laravel-specialist
Estimate: M
```

## Цель
Фронт знает, кто создатель мира (имя + аватар), без N+1 по каталогу.

## Контекст
- `WorldResource` отдаёт только `owner_id`; world-service в своей БД имён не хранит.
- Каталог — 20 миров за страницу: нужен батч-резолв владельцев, а не запрос на мир.

## Объём
1. auth-service: `POST /v1/internal/users/batch {ids:[...]}` → `{data:{users:[{id,name,avatar_url}]}}`
   (internal token, лимит 100 id, пустой массив → пусто).
2. world-service: `AUTH_SERVICE_URL` в config/env; `AuthUserClient::owners(ids)` с кешем 60 c
   на пользователя; `OwnerDirectory` (синглтон) — `prime(ids)` батчем + `get(id)`.
3. `WorldController::index/show` праймят каталог владельцев; `WorldResource` добавляет
   `owner: {id,name,avatar_url}` (или `null`, если не резолвится — не ломать каталог).
4. `SharedWorldResource` тоже отдаёт `owner` (публичная страница шаринга).

## Acceptance Criteria
- [x] `GET /worlds` и `GET /worlds/{id}` содержат `owner.name`.
- [x] auth недоступен → `owner: null`, каталог работает.
- [x] `php artisan test` auth+world, `pint --test` зелёные.

## Итог выполнения
- Дата: 2026-10-06. auth: `POST /internal/users/batch` (до 100 id). world: `AUTH_SERVICE_URL`,
  `AuthUserClient` (кеш 60 c/юзера), `OwnerDirectory` (синглтон, батч-прайм без N+1),
  `owner` в `WorldResource` и `SharedWorldResource`; прогрев в index/show/share.
  Флаг `worlds.owners_enabled` (в phpunit выключен) — тесты герметичны.
  Живьём: `GET /worlds` → `owner {id,name,avatar_url}`; smoke 72/72.

## API (контракт)
- `POST /api/v1/internal/users/batch` body `{ids:[int]}` → `{data:{users:[...]}}`.
- `WorldResource`/`SharedWorldResource` += `owner`.
