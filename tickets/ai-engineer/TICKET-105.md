# TICKET-105 — ai: пресеты OpenRouter (NSFW/RP, дешёвые модели)

```meta
Status: DONE (2026-10-06, seeded + real API test)
Sprint: 33
Depends: —
Skills: laravel-specialist
Estimate: S
```

## Цель
Сделать дешёвые NSFW/RP-модели OpenRouter доступными «из коробки» (без хардкода ключа).

## Ресерч
- Реестр `llm_providers.models` (jsonb) — единый источник списка моделей; отдельной таблицы моделей нет.
- `LlmProviderSeeder` создаёт запись `openrouter` (driver `openai_compatible`, base_url, без ключа, выключена).
- Провайдер включается и получает ключ в бек-офисе; до этого модели не отдаются в `/ai/providers`.
- Актуальные дешёвые uncensored/RP-модели (OpenRouter, цены за 1M in/out):
  - `thedrummer/cydonia-24b-v4.1` — $0.30/$0.50, 131K (лучший «дешёвый» выбор);
  - `cognitivecomputations/dolphin-mistral-24b-venice-edition` — $0.20/$0.90, 128K (есть `:free`, 32K);
  - `thedrummer/unslopnemo-12b` — ~$0.40/$0.40, 1M ctx;
  - `sao10k/l3.3-euryale-70b` — $0.65/$0.75, 131K (качество).
- `models.*` max 60 символов, `default_model` max 60 — все id проходят.

## Объём
1. Заменить список моделей `openrouter` в `LlmProviderSeeder` на курируемый (cheap-first), NSFW/RP.
2. `default_model` = самая дешёвая годная (`thedrummer/cydonia-24b-v4.1`).
3. Оставить провайдер выключенным и без ключа (включается в бек-офисе).
4. Тест: после seed запись содержит пресеты и корректный дефолт.

## Acceptance Criteria
- [ ] `openrouter` содержит 4 пресета, `default_model` — Cydonia.
- [ ] Провайдер остаётся `is_enabled=false`, ключ пустой.
- [ ] `composer analyse` + тесты зелёные.

## Risk
Низкий. Кавэат: повторный seed перезаписывает `models` (ручные правки админа затрутся) — задокументировано.

## Итог выполнения
- `LlmProviderSeeder`: у записи `openrouter` список моделей заменён на курируемый cheap-first NSFW/RP-набор,
  `default_model = thedrummer/cydonia-24b-v4.1`; провайдер по-прежнему без ключа/выключен по умолчанию.
- Пресеты: `thedrummer/cydonia-24b-v4.1` ($0.30/$0.50), `cognitivecomputations/dolphin-mistral-24b-venice-edition`
  ($0.20/$0.90, есть `:free`), `thedrummer/unslopnemo-12b` (~$0.40, 1M ctx), `sao10k/l3.3-euryale-70b` ($0.65/$0.75).
- Применено в dev-БД; `/api/v1/ai/providers` отдаёт openrouter с этими моделями и Cydonia по умолчанию.
- **Реальный API-тест** (OpenRouter, X-Internal-Token → `/internal/llm/once`): Cydonia, Venice, UnslopNemo, Euryale —
  все ответили в роли, **без отказов**.
- Тест сидера добавлен. ai-orchestrator 18 passed, analyse OK.
