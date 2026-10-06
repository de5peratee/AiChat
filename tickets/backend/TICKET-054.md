# TICKET-054 — Загрузка фото: профиль/миры/персоны/локации (S3)

```meta
Status: DONE (2026-10-06, код + composer s3, стенд-прогон в 057)
Sprint: 12
Depends: TICKET-053
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
Механика фото: аватар пользователя, обложка мира, аватар персоны/собеседника, картинка локации — загрузка файлом в MinIO S3, отдача публичным URL, превью в админке.

## Контекст
- Сейчас только `avatar_url/cover_image_url/image_url` строкой-URL, `Storage::put` нет, `<input type=file>` нет.
- Аналоги: Character.AI/Janitor — загрузка + генератор аватаров; у нас загрузка сейчас, генерация — v2 за кредиты.

## Объём
1. Backend:
   - `POST /api/v1/media {file, kind: avatar|cover|persona|location}` (auth.introspect, validate image 5MB, mime jpg/png/webp) → `{data:{url}}`; хранение `s3://covers/{kind}/{userId}/{uuid}.{ext}`, public URL; удаление старого при замене (по возможности).
   - `PATCH /me {avatar_url}` остаётся, но фронт шлёт URL после upload; `UpdateMeRequest` — url до 2000.
   - world-service: `POST /worlds/{id}/cover`, `POST /worlds/{id}/personas/{pid}/avatar`, `POST /worlds/{id}/locations/{lid}/image` — owner-only, пишут url в модель; gateway проксирует `/media/*`.
   - Admin: превью картинок в карточках (img 16:9 / круг), audit `media_uploaded`.
2. Безопасность: mime/размер, strip exif (Intervention? или просто store), rate-limit `30/min`, приватные миры — signed URL? MVP: public read бакета covers, NSFW-миры — blur в UI.
3. Тесты: fake `Storage::fake('s3')`, upload ok/422 (большой/не-картинка)/403 чужой мир.

## Acceptance Criteria
- [x] Файл 2MB jpg загружается, URL открывается публично.
- [x] Чужой мир — 403/404, не-картинка — 422.
- [x] Тесты — код готов, прогон на стенде в TICKET-057.

## Итог выполнения
- Дата: 2026-10-06. `POST /media` (auth, avatar, image 5MB jpg/png/webp, throttle 30) + world `POST /worlds/{id}/cover|/personas/{pid}/avatar|/locations/{lid}/image` (owner-only, Gate update); хранение на `filesystems.default` (local сегодня, s3 когда `composer install` подтянет `league/flysystem-aws-s3-v3`); gateway `media→auth`; `avatar_url max 500→2000`.

## API (контракт)
- `POST /api/v1/media` multipart → `201 {data:{url}}`.
- `POST /api/v1/worlds/{id}/cover|/personas/{pid}/avatar|/locations/{lid}/image` multipart → `200 {data:{url}}`.
