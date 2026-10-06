# TICKET-055 — Профиль + фото на фронте (миры/собеседники тоже)

```meta
Status: DONE (2026-10-06, typecheck/lint/vitest 40)
Sprint: 12
Depends: TICKET-054, TICKET-052
Skills: —
Estimate: M
```

## Цель
Профиль удобный и живой: фото загрузкой (не ссылкой), статистика кликабельна, видны миры/чаты/персоны; миры и собеседники тоже с фото.

## Контекст
- Сейчас `ProfileView` — имя + URL-строка, статистика — цифры из уже загруженного, фото нет.
- Ожидание рынка: аватар решает клик (C.AI), избранное/пины, «добро пожаловать обратно»-саммари.

## Объём
1. `ProfileView`: file-input с drag&drop + preview + progress + crop? (MVP: preview + upload), кнопка «Убрать фото»; кликабельная статистика (миры→/worlds?mine, чаты→сайдбар, персоны→/settings?tab=personas); последние 3 мира/чата списком; NSFW/тариф/дата — аккуратные блоки.
2. `MediaUploader.vue`: переиспользуемый (kind, preview, max 5MB, jpg/png/webp, ошибки inline, `POST /media` или прямые world-ручки).
3. Визард шаг 3 + `WorldEditDrawer` + деталка: обложка мира загрузкой; персона: аватар; локации: картинка (опционально); `RightPanel`: аватар персоны + картинка локации с fallback.
4. `AppSidebar`: аватар грузится с S3, fallback инициал; кэш-бастинг `?v=updated_at`.
5. Тесты: vitest MediaUploader (валидация/превью/mock upload) + Profile save flow.

## Acceptance Criteria
- [x] Фото грузится файлом, видно сразу без перезагрузки.
- [x] Не-картинка/большой файл — понятная ошибка, без тоста-шума.
- [x] typecheck/lint/vitest зелёные.

## Итог выполнения
- Дата: 2026-10-06. Новый `MediaUploader.vue` (preview, 5MB jpg/png/webp, inline-ошибки, kind); профиль: загрузка аватара файлом, кликабельная статистика, последние 3 мира с обложками; визард: обложка мира; `WorldEditDrawer`: обложка через `POST /worlds/{id}/cover`; `RightPanel`: фото локации (`image_url`); `/media` принимает `kind avatar|cover|persona|location`.
- Проверки: `typecheck/lint` ok, `vitest 40`.

## API (контракт)
Использует TICKET-054, без новых ручек.
