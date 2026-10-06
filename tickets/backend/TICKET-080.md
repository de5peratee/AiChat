# TICKET-080 — chat: единый ChatAuthorization и доменные исключения

```meta
Status: TODO
Sprint: 22
Depends: —
Skills: clean-code, laravel-specialist
Estimate: M
```

## Цель
Убрать шестикратное дублирование авторизации и связь сервисов с HTTP-ядром.

## Проблема
- Приватный `authorizeChat()` продублирован в `MessageController`, `ChatManageController`,
  `ChatMemoryController`, `ChatOperationController`, `ChatLocationController`, `StreamController`
  (+ инлайн в `ChatShareController`).
- `ChatService::create/update` используют `abort()` (`ChatService.php:36,40,55`) — сервис зависит от HTTP.
- Несогласованные 403/404 на одну ситуацию.

## Объём
1. Вынести `App\Auth\ChatAccess` (или трейт) с `authorize(Chat): void` и единым 404-семантизмом.
2. Ввести типизированные исключения (`WorldUnavailable`, `ForeignWorld`, `TemplateUnavailable`) и маппинг
   в `bootstrap/app.php` в 403/404/503.
3. Заменить дубли вызовами.

## Acceptance Criteria
- [ ] Дублей `authorizeChat` не осталось.
- [ ] Сервисы не вызывают `abort()`; HTTP-коды маппятся на границе.
- [ ] chat-сюита зелёная.

## Risk
Средний: рефакторинг множества контроллеров; строго под тестами.
