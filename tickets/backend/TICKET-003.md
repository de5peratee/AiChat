# TICKET-003 — Auth-service: register / login / me / logout

```meta
Status: DONE (2026-10-05, тесты: 23 passed)
Sprint: 0
Depends: TICKET-001
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Пользователи, Sanctum-токены, introspect для gateway.

## Бизнес-контекст
Free/Pro-планы и `age_confirmed` закладываются сразу (понадобятся в 023 для NSFW и биллинга).

## Объём
- Подключение `pgsql, DB_DATABASE=auth_db`.
- Миграции:
```sql
users(id BIGSERIAL PK, name VARCHAR(100), email CITEXT UNIQUE, password VARCHAR(255),
  avatar_url VARCHAR(500) NULL, plan VARCHAR(10) DEFAULT 'free' CHECK (plan IN ('free','pro')),
  age_confirmed BOOL DEFAULT false, is_admin BOOL DEFAULT false,
  remember_token VARCHAR(100) NULL, created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
-- personal_access_tokens — стандартный sanctum (с expires_at)
-- password_reset_tokens(email PK, token, created_at)
activity_log(id BIGSERIAL PK, user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
  action VARCHAR(100), subject_type VARCHAR(100) NULL, subject_id BIGINT NULL,
  meta JSONB NULL, ip VARCHAR(45) NULL, created_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_activity_user_created ON activity_log(user_id, created_at DESC);
-- User-персона (паттерн C.AI User Personas, см. RESEARCH.md §1): кем является юзер в чатах
user_personas(id BIGSERIAL PK, user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  name VARCHAR(100) NOT NULL, details TEXT NOT NULL (имя, вайб, бэкстори юзера),
  is_default BOOL DEFAULT false, created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_userpersonas_user ON user_personas(user_id) WHERE deleted_at IS NULL;
-- Инвариант: ровно одна is_default=true на юзера (observer переключает при смене).
```
- Маршруты: `POST /register` (name 2–100, email, password min 8 + confirmed), `POST /login` (throttle 10/мин), `GET /me` (auth:sanctum), `POST /logout` (revoke current), `GET /internal/me` (header `X-Internal-Token == INTERNAL_SECRET`, возвращает user по Bearer).
- `UserResource`, `AuthService` (хеш bcrypt 12, выдача токена `createToken('api', ['chat:write','world:manage'])`, `expires_at = +30d`), запись в `activity_log` (register/login).
- User-персоны: `GET/POST /me/personas`, `PATCH/DELETE /me/personas/{id}`, `POST /me/personas/{id}/make-default`.
  Default-персона подставляется в новые чаты (тикет 015 берёт её как `{{user_name}}`/контекст). Без деталей юзера — чат работает как раньше.
- Сиды: `admin@demo.local` (is_admin, pro), `user@demo.local` (free), пароль `password123` (только dev-сид!).

## Acceptance Criteria
- [ ] Цикл register→login→me→logout зелёный; дубль email → 422; неверный пароль → 401; me без токена → 401.
- [ ] `GET /internal/me` без `X-Internal-Token` → 403.
- [ ] Персоны: создание второй default снимает флаг с первой; удаление default → default становится первая оставшаяся.
- [ ] Pest ≥8 тестов, покрытие нового кода 100%.

## Проверки
`php artisan migrate:status` · `php artisan test --filter=Auth`

## Итог выполнения
- Дата: 2026-10-05. Auth-service (8081, `auth_db`): полный цикл register→login→me→logout + user-персоны.
- Что сделано:
  - Миграция: `users` (CITEXT email, plan CHECK free/pro, age_confirmed, is_admin), `user_personas`, `activity_log` (индекс user+created), sanctum-токены с `expires_at`.
  - Слои: FormRequests → `AuthService` (bcrypt, токен `chat:write+world:manage` +30д, activity register/login) → контроллеры (~15 строк) → Resources; ошибки валидации в JSON:API-формате `{"errors":{...}}`.
  - `UserPersonaObserver`: первая персона = default; смена снимает флаг; удаление default → старейшая оставшаяся.
  - `GET /internal/me` за `X-Internal-Token` (иначе 403); login за `throttle:10,1`; сиды admin/user demo.
- Проверки: 23 теста passed (422 дубль/короткий пароль, 401 неверный пароль/без токена, 403 internal, инвариант default, CITEXT case-insensitive); `migrate:status` Ran; `pint --test` чист.
