# TICKET-042 — Промо-страница Free/Pro + Free = 10 сообщений в день

```meta
Status: DONE (2026-10-06, auth/world/chat зелёные, vitest 37)
Sprint: 9
Depends: TICKET-031, TICKET-032
Skills: —
Estimate: M
```

## Цель
Вынести Free/Pro на отдельную промо-страницу с анимацией и подсветкой Pro; Free — 10 запросов в день.

## Контекст (ресёрч)
- Матрица тарифа была таблицей внутри настроек; Free-лимит 50.
- `auth/config/plans.php` и `chat/config/moderation.php` дублируют дефолт лимита.

## Объём
1. Free `daily_messages` = 10 (auth plans.php + chat moderation.php + docs).
2. `ProView.vue` (`/pro`): герой с анимированными звёздами и шиммером, карточки Free/Pro с подсветкой Pro,
   сетка фич, таблица сравнения, CTA.
3. Роут `/pro`; ссылки из настроек (сводка тарифа) и иконка короны в сайдбаре для не-Pro.
4. Тесты: usage-лимит берётся из конфига; summary-тест поднимает лимит.

## Acceptance Criteria
- [x] `/pro` открывается, Pro подсвечен, звёзды анимированы.
- [x] Free-энтайтлменты отдают `daily_messages = 10`; 11-е сообщение → 429.
- [x] typecheck/lint/vitest 37/build + backend зелёные.

## Итог выполнения
- Дата: 2026-10-06. `ProView` (герой адаптируется под тему/палитру, анимированные четырёхлучевые звёзды) + роут + ссылки; лимит 10 подтверждён живым `/me/entitlements`.
