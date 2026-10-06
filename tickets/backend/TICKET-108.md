# TICKET-108 — chat: скрытие провайдера, вывод провайдера из модели

```meta
Status: DONE (2026-10-06, chat-service 115 passed, analyse OK)
Sprint: 33
Depends: TICKET-105
Skills: laravel-specialist
Estimate: S
```

## Цель
Провайдер — внутренняя деталь (секрет): пользователь выбирает только модель, провайдер
подбирается автоматически.

## Объём
1. `AiProviderCatalog::providerForModel()` — провайдер по модели (дефолтный в приоритете).
2. `ChatService::create` — принимает `model` (и опц. `provider`) и выставляет `settings.provider`
   из модели; Free ограничен дефолтным провайдером (иначе 422).
3. `ChatService::update/mergeSettings` — при изменении `model` без явного `provider` выводит провайдера
   из модели (с той же Pro-проверкой).
4. `StoreChatRequest` — допускает `provider`.
5. Frontend: убран селектор провайдера из настроек чата; в селекте моделей — только название и
   преимущество, без провайдера; списки моделей фильтруются по тарифу.

## Acceptance Criteria
- [x] Провайдер нигде не показывается пользователю в выборе модели.
- [x] Смена модели сама переключает провайдера (Pro); Free остаётся на базовом.
- [x] Тесты + `composer analyse` зелёные.

## Risk
Средний: изменение логики выбора провайдера; покрыто тестами (create/patch/free/explicit).

## Итог выполнения
- `providerForModel` + вывод в create/update; явный provider приоритетнее вывода.
- Тесты: create/update выводят провайдера, Free не уходит с базового, явный provider побеждает.
- Frontend: provider-селектор убран, подсказка про Pro; модель показывается как «Cydonia 24B» +
  краткое преимущество (`src/lib/modelCatalog.ts`).
