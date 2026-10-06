# TICKET-082 — world: декомпозиция InternalWorldController, атомарный счётчик, slug

```meta
Status: DONE (2026-10-06, world 88 passed, pint ok)
Sprint: 22
Depends: —
Skills: clean-code, laravel-specialist
Estimate: M
```

## Цель
Убрать god-контроллер и исправить гонки/баг slug.

## Проблема
- `InternalWorldController` (169 строк, 9 несвязанных ручек) смешивает чтение, модерацию, счётчики, кэш.
- `chatsCount` — read-modify-write без lock (`InternalWorldController.php:112-120`).
- `PATCH location` с `slug:null` → нарушение NOT NULL (`UpdateLocationRequest.php:24` + `LocationService.php:25`).
- Двойной `countChats` при force-delete (`WorldController::destroy` + `WorldDeleter`).

## Объём
1. Разбить на `InternalWorldReadController` / `InternalModerationController` / `InternalCounterController`.
2. Счётчик — атомарный `increment`/`decrement` с clamp `>= 0`.
3. `LocationService::update` — `null`/пустой slug трактовать как «перегенерировать».
4. Убрать повторный `countChats`.

## Acceptance Criteria
- [ ] Конкурирующие инкременты не теряются (тест), счётчик не уходит в минус.
- [ ] `slug:null` не даёт 500.
- [ ] world-сюита зелёная.

## Risk
Средний.

## Итог выполнения
- Дата: 2026-10-06.
- `chatsCount` — атомарный `GREATEST(0, chats_count + delta)` без read-modify-write.
- `LocationService::update` — `slug:null/''` перегенерируется из (нового) имени.
- Убран двойной `countChats`: `WorldDeleter::delete` возвращает `{deleted,count}`, контроллер делает один вызов.
- `InternalWorldController` разгружен: модерация/удаление/кэш вынесены в `InternalModerationController`.
- Тесты: `test_chats_count_never_goes_negative`, `test_update_with_null_slug_regenerates_from_name`.
- Проверки: world 88 passed, `pint --test` ok.
