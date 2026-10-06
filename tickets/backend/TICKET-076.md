# TICKET-076 — Медиа: расширение из MIME, не из имени файла

```meta
Status: DONE (2026-10-06, auth 31/world 86 passed, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: XS
```

## Цель
Исключить сохранение загруженного файла с клиентским расширением (потенциальная RCE-цепочка на local-диске).

## Проблема
- `auth-service/app/Http/Controllers/MediaController.php:25` и
  `world-service/app/Http/Controllers/WorldMediaController.php:59` формируют путь через
  `$file->getClientOriginalExtension()`. Валидация `mimes` проверяет MIME, поэтому валидный PNG с именем
  `shell.php` сохранится как `.php` на `public`-диске.
- Нет обработки ошибок `Storage::put`.

## Объём
1. Использовать `$file->hashName()` (или `guessExtension()` в allowlist) для имени/расширения.
2. Тест: загрузка `x.png`, названного `shell.php`, сохраняется с безопасным расширением.

## Acceptance Criteria
- [ ] Сохраняемое расширение ∈ {jpg,jpeg,png,webp}, независимо от имени файла.
- [ ] auth/world сюиты зелёные, `pint --test` чист.

## Risk
Низкий.

## Итог выполнения
- Дата: 2026-10-06.
- `MediaController`/`WorldMediaController`: расширение из `guessExtension()` с allowlist, а не из имени файла.
- Тесты: auth `MediaTest`, world `WorldMediaTest` — PNG с именем `weird.xyz` сохраняется как `.png`.
- Проверки: auth 31/world 86 passed, `pint --test` ok.
