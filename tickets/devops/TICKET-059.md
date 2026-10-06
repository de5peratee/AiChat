# TICKET-059 — S3 везде: S3Mock вместо MinIO + сквозная проверка

```meta
Status: DONE (2026-10-06, live S3 E2E побайтово, backend 326, smoke 72/72)
Sprint: 14
Depends: TICKET-053, TICKET-054
Skills: laravel-specialist
Estimate: M
```

## Цель
S3 работает корректно везде: один бакет, одинаковый код дисков, загрузка/чтение/права
проверены живьём побайтово, а не «на бумаге».

## Контекст
- MinIO мёртв в доступном registry (`minio/minio` и `quay.io/minio/minio` — pull denied),
  из-за чего `make up-all` падал, а S3 существовал только в `.env.example`.
- Найдены и исправлены по ходу проверки:
  1. `league/flysystem-aws-s3-v3` был в `composer.json`, но НЕ в `composer.lock`/vendor
     (lock никто не обновлял) → `PortableVisibilityConverter not found` при первом же PUT.
     Доустановлен в auth/world (`composer require ^3.0`, lock закоммичен).
  2. `WorldMediaController` авторизовал несуществующей способностью `update` (в `WorldPolicy`
     её нет — там `manage`) → владелец получал 403 на свои же загрузки. Переведено на
     `denies('manage')` как в остальных контроллерах.
  3. Два бакета (`covers`+`avatars`) в minio-init против одного `AWS_BUCKET=covers` в коде.
     Оставлен один бакет `covers`, всё — префиксами (`avatars/…`, `covers/…`).
  4. Мёртвые `S3_*` ключи в `auth .env.example` (конфиг читает только `AWS_*`) — заменены
     стандартным `AWS_*` блоком.

## Объём
1. `infra/docker-compose.yml`: `minio/minio-init` → один `s3` (`adobe/s3mock:4.9.0`, тянется
   с Docker Hub): `INITIAL_BUCKETS=covers`, персистентность на `s3data`, healthcheck
   `wget favicon.ico`, только path-style. Порт `${S3_PORT:-9000}:9090`.
2. `.env.example` (6 шт): `AWS_ENDPOINT=http://s3:9090` (+`AWS_URL=http://localhost:9000/covers`,
   path-style). Стенд-песочница переведена на S3 (`auth/world .env`: `FILESYSTEM_DISK=s3`).
3. `WorldMediaController`: `manage`-гейт (unit: world 77 passed, pint чист).

## Acceptance Criteria
- [x] `POST /media` → 201 → `GET <url>` 200, байты идентичны (S3Mock, path-style).
- [x] Обложка/аватар персоны/картинка локации → 200 + identical; чужой → 403.
- [x] Админка Health `media_storage` → healthy.
- [x] `make up-all` больше не упирается в MinIO pull.

## Итог выполнения
- Дата: 2026-10-06. Живой прогон: аватар (44), обложка (106), персона (85), локация (153) —
  все 200 + `cmp identical`; stranger 403; `media_storage: healthy`. Backend 326, smoke 72/72
  повторно зелёные после правок. S3Mock без auth-консоли — публичное чтение без подписи
  проверено curl без заголовков (200).
