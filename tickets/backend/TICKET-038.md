# TICKET-038 — Стабильность запросов: rate-limit, фоновые сбои, герметичные тесты

```meta
Status: DONE (2026-10-06, gateway 26, frontend vitest 37)
Sprint: 9
Depends: TICKET-002, TICKET-033
Skills: —
Estimate: M
```

## Цель
Устранить ложные «отвалились чаты и миры» после отправки сообщения и сделать тестовую среду герметичной.

## Контекст (ресёрч)
- После серии запросов gateway отдаёт 429 и **одновременно** `/chats` и `/worlds` → «Чаты/Миры не загрузились».
- Причина: Laravel сортирует `ThrottleRequests` в `middlewarePriority` раньше кастомного `auth.introspect`,
  поэтому лимитер не видел `gateway_user` и считал всех по IP (общий бакет 60/мин).
- Дополнительно: фоновый `loadChats` при сбое выставлял `chatsError` даже при уже загруженном списке.
- Тесты: Docker `env_file` протекал в PHPUnit; `<env>` без `force` не переопределял, а Laravel читает
  `$_SERVER` (ServerConstAdapter) раньше `$_ENV` → тесты шли против боевых БД/секретов.

## Объём
1. Gateway: лимит авторизованных 300/мин, анонимных 60/мин; русские 429 с кодом `RATE_LIMITED`/`MESSAGE_RATE_LIMITED`.
2. `bootstrap/app.php`: `prependToPriorityList(ThrottleRequests::class, AuthIntrospect::class)`.
3. Frontend client: единичный ретрай GET при сетевом/5xx сбое; `apiErrorMessage` для 429.
4. Stores: `chatsErrorMessage`/`messagesErrorMessage`/`worlds.errorMessage`; фоновый сбой не сбрасывает список.
5. Тесты: `force="true"` в phpunit.xml всех сервисов + `TestCase::createApplication()` sync `$_ENV`→`$_SERVER`.

## Acceptance Criteria
- [x] 120 подряд авторизованных запросов — без 429.
- [x] `/chats` и `/worlds` не «падают» вместе; ошибка видна только когда показывать нечего.
- [x] Все backend-наборы идут с тестовыми настройками (testing/sqlite|*_test/array).
- [x] `pint --test` PASS; gateway 26 passed.

## Итог выполнения
- Дата: 2026-10-06.
- Сделано: поднят лимит, исправлен порядок middleware, добавлены дружелюбные 429 и ретраи GET, устойчивые stores,
  герметизация тестов (env force + sync). Проверки: gateway 26, 120/120 без 429, smoke 65.
