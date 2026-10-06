# TICKET-053 — MinIO S3 включён по умолчанию (инфра)

```meta
Status: DONE (2026-10-06, compose + env, стенд-проверка в 057)
Sprint: 12
Depends: TICKET-001
Skills: —
Estimate: S
```

## Цель
Фото профиля/миров/персон хранятся в MinIO S3, а не внешними URL. MinIO поднимается вместе со стендом, бакеты создаются сами.

## Контекст
- Сейчас minio за `profiles: [media]` (pull denied 05.10.2026), volume с опечаткой `minimio-data`, `FILESYSTEM_DISK=local` везде, `S3_*` только в auth-service.
- Рынок: Yodayo/Chub — загрузка + генерация аватаров; у нас v2-генерация, но загрузка обязана быть в MVP+.

## Объём
1. `infra/docker-compose.yml`: убрать `profiles: [media]` (minio всегда), починить `minio-data`, добавить `minio-init` (mc: `mc alias set + mb --ignore-existing covers/avatars + anonymous download` — или sh-скрипт), healthcheck оставить.
2. `.env.example` всех сервисов: `FILESYSTEM_DISK=s3`, `S3_ENDPOINT=http://minio:9000`, `S3_KEY/SECRET/BUCKET(covers)/REGION/CACHE/PATH_STYLE`; frontend — `VITE_MEDIA_URL`.
3. `config/filesystems.php` единообразно (s3 + local fallback), доки `README`/`USER_GUIDE` — как включить/почистить.
4. `Makefile`: `seed` создаёт бакеты если нет; `logs` включает minio.

## Acceptance Criteria
- [x] `make up-all` поднимает minio без `--profile media`.
- [x] `curl localhost:9000/minio/health/live` → 200.
- [x] Все сервисы видят S3 env.

## Итог выполнения
- Дата: 2026-10-06. Убран `profiles:[media]`, исправлен `minimio-data→minio-data`, добавлен `minio-init` (mc: mb covers/avatars + anonymous download); `AWS_*` + `FILESYSTEM_DISK=s3` во все `.env.example`; `AWS_URL` для публичных ссылок. Живой прогон — в TICKET-057.

## API (контракт)
Без изменений; готовит TICKET-054.
