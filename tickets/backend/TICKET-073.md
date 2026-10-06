# TICKET-073 — Админ-доступ по identity, не по подделываемому заголовку

```meta
Status: TODO
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: S
```

## Цель
Убрать доверие к клиентскому заголовку `X-User-Is-Admin` там, где уже есть разобранная identity, и снизить
поверхность атаки прямого доступа к внутренним портам.

## Проблема
- `chat-service/app/Http/Controllers/ReportController.php:110-115` и
  `app/Http/Controllers/ModerationAdminController.php` проверяют `X-User-Is-Admin === '1'` вручную,
  хотя `ResolveIdentity` уже кладёт `ServiceIdentity` (с `isAdmin`) в `$request->attributes`.
- `ai-orchestrator/app/Http/Controllers/AdminUsageController.php:22` — то же самое.
- `world-service` резолвер доверяет `X-User-Id/Plan/Is-Admin`; внутренние сервисы опубликованы на
  `0.0.0.0` (`infra/docker-compose.yml`), обходя gateway.

## Объём
1. chat-service: заменить `requireAdmin()` на проверку `ServiceIdentity::isAdmin`; удалить чтение заголовка.
2. ai-orchestrator: принимать identity из общего middleware `ResolveIdentity` (добавить, если нет), проверять `isAdmin`.
3. `infra/docker-compose.yml`: внутренние сервисы (`auth/world/chat/ai/admin/realtime`) слушать на
   `127.0.0.1:port` вместо `0.0.0.0` (dev-удобство сохраняется, наружу торчит только gateway).

## Acceptance Criteria
- [ ] `adminIndex`/`moderate` недоступны при отсутствии identity-флага admin, даже если заголовок подделан.
- [ ] Все затронутые сюиты зелёные; добавлен негативный тест на подделку заголовка.
- [ ] `pint --test` чист.

## Testing
```bash
docker compose exec chat-service php artisan test --filter=ModerationAndReports
docker compose exec ai-orchestrator php artisan test
```

## Risk
Низкий: логика доступа уже централизована в gateway; меняется источник правды внутри сервиса.
