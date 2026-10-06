# TICKET-089 — admin: устранить N+1 в списках

```meta
Status: TODO
Sprint: 26
Depends: —
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Список из N строк должен давать константное число запросов.

## Проблема
`$appends`-аксессоры выполняют запрос на строку: `ReportRecord::subject_label/subject_url`,
`ChatRecord::messages_count/last_message_snippet`, `WorldRecord::personas/locations/lore_count`,
`PlatformUser::credits_balance/chats_count/user_personas_count`, `CreditsLedgerRecord::user_balance`.
Ни один ресурс (кроме пользователей MoonShine) не задаёт `$with`/`withCount`.

## Объём
1. `withCount` для счётчиков; eager-load связей; `subject_url` — только на detail.
2. Тест, считающий запросы для страницы из 20 строк (константа).

## Acceptance Criteria
- [ ] Индексная страница каждого ресурса — константное число запросов.
- [ ] admin-сюита зелёная.

## Risk
Низкий.
