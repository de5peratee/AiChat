# TICKET-090 — world/chat: кэш каталога и внешние вызовы

```meta
Status: TODO
Sprint: 26
Depends: —
Skills: laravel-specialist
Estimate: S
```

## Цель
Убрать устаревание публичного каталога и лишние внешние вызовы.

## Проблема
- `world-service`: мутации не инвалидируют `worlds:public:*` (только internal clearWorldsCatalogCache).
- `clearWorldsCatalogCache` использует Redis `KEYS` (блокирующий O(N)).
- `ChatController::index` → `ChatPresenter::present` может дать N×3 HTTP на холодном кэше.
- `ChatService::delete` и internal destroy расходятся по семантике (soft-delete messages, счётчик).

## Объём
1. Инвалидация кэша при create/update/destroy.
2. `SCAN` вместо `KEYS`.
3. Пакетная подгрузка владельцев/провайдеров в презентере.
4. Согласовать удаление чата.

## Acceptance Criteria
- [ ] Новая публичная мира видна сразу после создания.
- [ ] Нет `KEYS` в коде.
- [ ] Списки чатов не делают HTTP на строку при прогретом кэше.

## Risk
Средний.
