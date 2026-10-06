# TICKET-071 — Подключение OpenRouter (DeepSeek V4.1 Flash) + стабильный APP_KEY

```meta
Status: DONE (2026-10-06, gateway 26/ai 46, pint, live)
Sprint: 19
Depends: TICKET-025
Skills: —
Estimate: S
```

## Цель
Играть на реальной модели DeepSeek V4.1 Flash через OpenRouter; ключ хранить в реестре
провайдеров (зашифрованным), а не в коде/env.

## Проблемы, найденные по ходу
1. **Дрейф APP_KEY**: Dockerfile на каждом старте делал `key:generate --force`, перезаписывая
   `.env`; HTTP-процесс читал `.env`, CLI — env контейнера → зашифрованные ключи провайдеров
   становились нечитаемыми (`The MAC is invalid`). Зашифрованное значение ещё и легло не в том
   формате каста (`serialize=false`).
2. **Таймаут gateway 5с**: ручки `/v1/ai/*` (reasoning-модель) не укладывались → 502.

## Объём
1. Dockerfile: `key:generate` только если `APP_KEY` отсутствует.
2. Gateway: отдельный таймаут для `/v1/ai/*` (`services.ai_proxy_timeout`, по умолчанию 90с).
3. Реестр: `openrouter` включён и назначен дефолтным, модель `deepseek/deepseek-v4.1-flash`.
4. `AI_MODEL_DEFAULT`/`AI_MODEL_CHEAP` (chat, ai) → `deepseek/deepseek-v4.1-flash`.

## Acceptance Criteria
- [x] Провайдер openrouter: `has_api_key=true`, ping ok, `deepseek/deepseek-v4.1-flash`.
- [x] Ключ переживает рестарт контейнера.
- [x] Новый чат отвечает через DeepSeek (live).
- [x] gateway/ai тесты и pint зелёные; ключ не в репозитории.

## Итог выполнения
- Дата: 2026-10-06. Ключ задан в БД через каст (`encrypt(..., false)`); провайдер дефолтный.
  Проверено: ping ok, чат отвечает. Внешняя сеть временами отваливается (SSL timeout к
  openrouter.ai и google) — circuit-breaker тогда отдаёт 500; код корректен.
