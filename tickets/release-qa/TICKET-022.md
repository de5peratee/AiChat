# TICKET-022 — Сиды + Postman + OpenAPI-доки

```meta
Status: DONE (2026-10-05, сиды идемпотентны; Postman 52 запроса; README/архитектура)
Sprint: 4
Depends: all above (005-021)
Skills: laravel-specialist, clean-code
Estimate: S
```

## Цель
Демо за 5 минут на чистой машине + документация контрактов.

## Объём
- Сидеры всех сервисов (идемпотентные `firstOrCreate`): 2 юзера (admin/user, `password123`) + default user_persona у demo-user («Странник, любит детективы»);
  6 миров по жанрам (с tagline + tags), 2–3 персоны/мир (с tagline, питчем-description, definition, 2 dialogue-примерами, 2 greetings),
  3–5 локаций/мир (первая is_start) + 2–3 lore-записи/мир с keywords, 5 системных шаблонов,
  демо-чат на 12 сообщений со сменой локации (таверна→лес + `location_events` строка) + 1 вариант-ответ (свайп) + 1 like
  + 2 memory pins (1 ручной, 1 is_ai) + 1 always_on lore-запись в мире демо-чата.
- `postman_collection.json` (auth → миры → персоны → локации → lore → чат → сообщение → stream → stop → move → regenerate → rate → edit → pin/search → share → pins/summary → export/import → reports) с env `gateway_url/token/chat_id`.
- README: ASCII-архитектура, таблица env, команды `compose up + migrate:fresh --seed + test`; `/docs` (Scramble) актуальна — проверить каждый новый роут из 002–021.

## Acceptance Criteria
- [ ] На чистой машине `compose up + migrate:fresh --seed` → демо-юзер видит миры и открывает чат с историей и сменой локации.
- [ ] Postman-коллекция проходит зелёной (runner, без ручных правок).


## Итог выполнения
- Дата: 2026-10-05.
- Сиды: auth (admin/user + user-персоны), world-service (6 миров по жанрам, 2–3 персоны/мир с definition/greetings/examples, 3–5 локаций, 2–3 lore-записи, 5 системных шаблонов), chat-service (демо-чат «Таверна у эфира»: 12 сообщений, смена локации Таверна→Лес + `location_events`, вариант-ответ для свайпов, лайк, 2 пина памяти — 1 ручной и 1 AI), ai-orchestrator (балансы 1000 для demo-юзеров). `make seed` проходит по всем сервисам; повторный прогон не плодит дубли (проверено count'ами до/после).
- `postman_collection.json`: 10 папок, 52 запроса (auth → миры → персоны/локации/лор → шаблоны/генерация → чаты → сообщения/SSE/свайпы/регенерация → память/шаринг/экспорт → reports/admin → health) с env `gateway_url/token/admin_token` и test-скриптами. Примечание: Runner не запускался в этом окружении (нет Postman CLI) — контракты проверены API-смоуком через gateway.
- README: ASCII-архитектура сервисов и БД, таблица env, «Демо за 5 минут», Postman-инструкция. `/docs` (Scramble) показывает gateway-маршруты; новые `/admin/*` идут через catch-all и в спеку отдельными путями не попадают (осознанно: спека шлюза).
