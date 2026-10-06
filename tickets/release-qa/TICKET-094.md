# TICKET-094 — Наблюдаемость: структурированные логи и schedule

```meta
Status: TODO
Sprint: 28
Depends: TICKET-079
Skills: laravel-specialist
Estimate: S
```

## Цель
Каждая критическая ошибка диагностируема; Horizon-метрики ведутся.

## Проблема
- Ошибки межсервисных вызовов логируются без `request_id` и без сущностей (chat/world/user).
- Нет `horizon:snapshot` в расписании → метрики Horizon не пишутся.
- `catch (\Throwable) {}` в `MediaController`/`HealthController` без лога.
- `InternalProviderResetController` не применяет `$default`.

## Объём
1. Единый контекст логов (`request_id`, `chat_id`, `user_id`) в сервисах.
2. `routes/console.php`: `Schedule::command('horizon:snapshot')->everyFiveMinutes()`.
3. Логировать проглоченные исключения.
4. Исправить `InternalProviderResetController`.

## Acceptance Criteria
- [ ] Ошибка LLM/мира/очереди сопоставима с запросом по `request_id`.
- [ ] `horizon:snapshot` в расписании.
- [ ] Нет пустых `catch`.

## Risk
Низкий.
