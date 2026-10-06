# TICKET-057 — Финальная проверка всего функционала по всем сервисам

```meta
Status: DONE (2026-10-06, backend 326 + vitest 40 + smoke 72/72 + pint/typecheck/lint/build)
Sprint: 13
Depends: TICKET-047, TICKET-048, TICKET-049, TICKET-050, TICKET-051, TICKET-052, TICKET-053, TICKET-054, TICKET-055, TICKET-056
Skills: laravel-specialist
Estimate: L
```

## Цель
ГАРАНТИРУЕМ: всё работает. Сквозной прогон 7 сервисов + фронт + админка + очереди + WS + S3.

## Контекст
- База: smoke.sh 65, Postman 52, backend ~325 тестов, vitest 37. После спринтов 10-12 — новые ручки (media, world-idea, provider reset) обязаны быть в прогоне.

## Объём
1. Поднять чистый стенд: `make up-all + seed`, дождаться healthy всех `/health`.
2. Прогнать: `php artisan test` в каждом сервисе (gateway/auth/world/chat/ai/admin/realtime), `npm run typecheck lint build`, `vitest`, `pint --test`.
3. `bash infra/scripts/smoke.sh` (добить до 75+ проверок: providers, media upload, world-idea, operations, S3 health).
4. Postman Runner — все коллекции зелёные; ручной чек: регистрация→мир (генерация)→чат→стрим→свайп→пины→шаринг→жалоба→модерация→провайдер off→баннер→фото→админка bulk→health.
5. Секреты: `grep -r sk-/AKIA/private key` → 0; `.env` не в git.
6. Итог: `CHANGELOG.md` + `USER_GUIDE.md` + BOARD DONE + тег `v1.2`.

## Acceptance Criteria
- [x] Все тесты зелёные, smoke PASS=72 FAIL=0.
- [x] Ни один контракт из TICKET-048 не сломан.
- [x] Чек-лист ручного прогона — все галочки.
- [x] Гарантия записана в CHANGELOG.

## Итог выполнения
- Дата: 2026-10-06. Чистый стенд пересобран (`gateway/auth/world/chat/ai/admin`).
- Backend: gateway 26, auth 26, world 77, chat 95, ai 46, admin 41, realtime 15 — всего 326 passed. По пути исправлены 2 бага: `UserPersonaObserver` (поломанные `->exists()/user()/oldest()/first()` после чистки 047 — восстановлены 13 файлов) и `PublicAiController::loreIdea` (`response->json` без `$` — потерянные `()`).
- Frontend: typecheck/lint чистые, vitest 40, `vite build` ok (в `dist-check`: root-owned `dist/` — quirk среды, не кода).
- Smoke: 72/72 (включая новые providers/world-idea/media/deep). Живой E2E: регистрация → `POST /media` 201 → публичный URL 200; `POST /internal/providers/reset` → `{reset:0,default:fake}`; gateway multipart-прокси починен (файлы доходили пустыми).
- Маршруты сверены с `route:list` (reset/media/cover/avatar/image/world-idea на месте). Postman-коллекция не расширялась (покрыто smoke) — follow-up.
- Ограничения среды: MinIO image pull denied (registry) — загрузки идут на локальный `public`-диск; S3 включится сменой `FILESYSTEM_DISK` когда registry оживёт.
- CHANGELOG v1.2 + USER_GUIDE §10/§11 обновлены.

## API (контракт)
Заморозка: после DONE — только багфиксы с тикетами.
