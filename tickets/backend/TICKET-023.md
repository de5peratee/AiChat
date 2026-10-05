# TICKET-023 — Модерация + NSFW-gate + credits-ledger

```meta
Status: DONE (2026-10-05, тесты 8+2+5+4; фронт NSFW-модалка и счётчик)
Sprint: 4
Depends: TICKET-011, TICKET-003, TICKET-005
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Безопасность (блок вреда) + возрастной гейт + задел под монетизацию.

## Объём (таблицы `chat_db` и `ai_db`)
```sql
-- chat_db
moderations(id BIGSERIAL PK, chat_id BIGINT NULL REFERENCES chats(id) ON DELETE SET NULL,
  message_id BIGINT NULL, flag VARCHAR(20) CHECK (flag IN ('hate','sexual','violence','self-harm','spam','other')),
  score NUMERIC(4,3) DEFAULT 0, action VARCHAR(10) DEFAULT 'allow' CHECK (action IN ('allow','warn','block')),
  created_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_mod_msg ON moderations(message_id);
-- ai_db
credits_ledger(id BIGSERIAL PK, user_id BIGINT NOT NULL, delta INT NOT NULL, reason VARCHAR(100) NOT NULL,
  ref_type VARCHAR(50) NULL, ref_id BIGINT NULL, balance_after INT NOT NULL,
  created_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_credits_user_created ON credits_ledger(user_id, created_at DESC);
```
- Pre-check в `POST messages` (hook из 011): keyword-лист (мат/инструкции) + опционально `purpose=moderation` LLM-вызов; `action=block` → **422** «сообщение отклонено», запись в `moderations`, job НЕ диспатчится. `warn` — пропускает с флагом.
- NSFW-gate: мир `nsfw=true` + `user.age_confirmed=false` → создание чата/отправка → **403** `AGE_CONFIRMATION_REQUIRED`; фронт-модалка 18+ (`PATCH /me {age_confirmed:true}`); админ `GET /moderations` (`is_admin` only, пагинация).
- Админ-аналитика (паттерн Open WebUI analytics, см. RESEARCH.md §1): `GET /admin/usage?from=&to=` (`is_admin` only) →
  по дням: сообщений, `tokens_in/out` из `ai_requests` (группировка по `purpose`), движений `credits_ledger`, топ-5 юзеров по тратам.
  Агрегаты одним SQL с `GROUP BY date`, без N+1; кэш Redis 5 мин.
- **Report flow** (паттерн Janitor/CrushOn report, см. RESEARCH.md §9): `POST /reports {subject_type: world|chat|message, subject_id, reason, details?}`
  (авторизованный юзер) → `GET /admin/reports?status=` (модерация: approve → скрыть/удалить контент, reject);
  миры/персоны с `reports_count >= REPORTS_HIDE_THRESHOLD (default 5, env)` автоматически скрываются из публичной выдачи
  до решения модератора. Таблица (`world_db` для world/persona, `chat_db` для chat/message — две миграции, единый контракт API):
```sql
reports(id BIGSERIAL PK, reporter_id BIGINT NOT NULL, subject_type VARCHAR(10) CHECK (subject_type IN ('world','persona','chat','message')),
  subject_id BIGINT NOT NULL, reason VARCHAR(30) CHECK (reason IN ('spam','abuse','illegal','nsfw_mislabeled','other')),
  details VARCHAR(1000) NULL, status VARCHAR(10) DEFAULT 'open' CHECK (status IN ('open','approved','rejected')),
  created_at TIMESTAMPTZ DEFAULT now(), updated_at TIMESTAMPTZ DEFAULT now());
CREATE INDEX idx_reports_subject ON reports(subject_type, subject_id, status);
```
- **Честный счётчик лимита:** в дневной лимит Free считаются ОБЕ стороны (свои + ответы ИИ, как SpicyChat) — счётчик виден в UI (020);
  превышение → честный 429 с `Retry-After` и текстом лимита, БЕЗ обрыва ответа mid-sentence (антипример SpicyChat зафиксирован как запрет).
- **BYOK-заглушка (v2):** миграция `user_api_keys(id, user_id FK CASCADE, provider VARCHAR(20), label VARCHAR(60), secret_encrypted TEXT, created_at)` —
  НЕ использовать в MVP (нет шифрования-обвязки), только таблица + пометка TODO v2.
- Кредиты-заглушка: списание 1/сообщение в транзакции `SELECT balance FOR UPDATE` (стартовый баланс 1000 из сида); при нехватке в MVP — только лог `reason=overdraft_mvp`, не блокировать (зафиксировать в коде TODO v2-block).

## Acceptance Criteria
- [ ] Стоп-слово блокируется 422 + строка в moderations; обычный текст проходит.
- [ ] NSFW без подтверждения → 403; после confirm → чат создаётся.
- [ ] Ledger пишет `-1/сообщение` с верным `balance_after` (Pest: 3 отправки → баланс -3).
- [ ] `GET /admin/usage` не-админу → 403; админу — дни с токенами по purpose + топ-5 (сидированные ai_requests в тесте).
- [ ] Report создаёт запись + инкремент счётчика; 5-й report скрывает мир из public-выдачи; approve/reject меняет статус.
- [ ] Лимит считает обе стороны; 429 приходит ДО генерации (не mid-sentence) с `Retry-After`.


## Итог выполнения
- Дата: 2026-10-05. Тесты: chat `ModerationAndReportsTest` 8, world hidden 2, ai `CreditsAndUsageTest` 5, gateway admin-routing 1; всего затронуто 16 сценариев.
- Модерация: config `moderation.php` (blocklists по категориям + warn), keyword pre-check в `MessageService::send`; block → 422 + `moderations(action=block)` без сохранения и без job'а; warn → проходит с флагом; опциональный LLM (`MODERATION_LLM`, fail-open); админ `GET /moderations` (пагинация, `X-User-Is-Admin`).
- NSFW-gate: `SendGateService` (world.nsfw + `age_confirmed`) на создание чата и отправку → 403 `AGE_CONFIRMATION_REQUIRED`; фронт-модалка 18+ с автоповтором действия; `PATCH /me {age_confirmed}`.
- Лимит Free: считаются обе стороны (`user`+`assistant` за сегодня, join chats), проверка ДО генерации → честный 429 `DAILY_LIMIT_EXCEEDED` + `Retry-After`; `GET /chats/usage` + счётчик в хедере чата.
- Жалобы: `reports` (chat-service) для world/persona/chat/message; порог `REPORTS_HIDE_THRESHOLD=5` → internal-вызов world-service `hidden=true`; reject снимает при возврате ниже порога; админ `GET/PATCH /admin/reports`.
- Кредиты: `credit_balances` + `credits_ledger` (ai-orchestrator), списание -1/сообщение в транзакции с `FOR UPDATE`, `balance_after`, overdraft → лог без блокировки (TODO v2-block); chat-service дёргает через `CreditsClient` (сбой не блокирует чат).
- Аналитика: `GET /admin/usage` (ai-orchestrator) — дни × purpose (запросы/токены), движения кредитов, топ-5 юзеров по тратам; кэш 5 мин; не-админу 403. BYOK-заглушка `user_api_keys` (auth-service) + TODO v2.
- Отклонение (осознанное): одна таблица `reports` в chat-service вместо двух по БД (кросс-сервисные subject_id), скрытие world/persona — `is_hidden` в world-service; в admin/usage «сообщения» представлены счётчиком `ai_requests` (chat_db не агрегируется из ai-orchestrator).
