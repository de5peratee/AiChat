# TICKET-053 — MinIO S3 включён по умолчанию (инфра)

```meta
Status: TODO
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
- [ ] `make up-all` поднимает minio без `--profile media`.
- [ ] `curl localhost:9000/minio/health/live` → 200.
- [ ] Все сервисы видят S3 env (проверка `php artisan tinker --execute="config('filesystems.disks.s3.endpoint')"`).

## API (контракт)
Без изменений; готовит TICKET-054.
