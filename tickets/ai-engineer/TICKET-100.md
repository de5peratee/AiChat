# TICKET-100 — ai: «живой» стиль ответов (настройка диалога)

```meta
Status: DONE (2026-10-06)
Sprint: 32
Depends: —
Skills: laravel-specialist
Estimate: M
```

## Цель
Ответы должны звучать живо и в роли, а не «как ИИ». Настройка — в диалоге.

## Проблема (ресерч)
- `ChatContextBuilder` собирает system = snapshot + POV-гвард + слои памяти + пост-нюдж.
  Нет директивы про живость/стиль.
- `few_shot_examples` шаблона хранится и редактируется, но **не используется** при генерации.
- `ChatResource` не отдаёт `settings` → настройки чата не round-trip'ятся в UI.
- Нет параметров `frequency_penalty`/`presence_penalty` (антиповторы).

## Объём
1. Чат-настройка `style` (`balanced|cinematic|playful|minimal`) + директива стиля в `ChatContextBuilder`
   (слой рядом с `POV_GUARD`), влияющая на тон/живость/анти-«ИИ» формулировки.
2. Проброс в `config/context.php` allowlist, `Chat::contextSettings()`, `UpdateChatRequest`,
   `ChatService::mergeSettings()`.
3. Отдавать `settings.context` в `ChatResource` (round-trip в UI).
4. Подключить `few_shot_examples` шаблона к сборке контекста (если заданы).
5. Инструкция в промпт: использовать markdown и LaTeX (`$…$`/`$$…$$`).
6. Тесты на сборку контекста и на round-trip настроек.

## Acceptance Criteria
- [ ] Стиль влияет на system-промпт; дефолт не ломает текущее поведение.
- [ ] Настройки чата возвращаются в UI.
- [ ] Тесты + `composer analyse` зелёные.

## Risk
Средний: качество промпта; покрыть тестами сборку, не «вкус».

## Итог выполнения
- `ChatContextBuilder`: слои `style` (balanced/cinematic/playful/minimal) + `format` (markdown + LaTeX),
  анти-«ИИ» и «от лица {{char}}» формулировки.
- `config/context.php:style`, `UpdateChatRequest` (`context.style`), allowlist/merge/sanitize — автоматически.
- `ChatResource` отдаёт `settings` → настройки round-trip'ятся в UI; селектор стиля в `ChatSettingsDrawer`.
- Тест на директиву стиля и формат. chat-service 105 passed.
- Follow-up: подключить `few_shot_examples` шаблона к сборке контекста.

## Дополнение (anti-refusal + NSFW)
- `ChatContextBuilder::ROLE_LOCK`: жёсткий запрет выхода из роли и отказов
  («я всего лишь рассказчик», «не могу», «мне жаль»).
- `NSFW_PERMISSION` добавляется только при `world.nsfw === true` **и** `user.age_confirmed === true`
  (сигналы уже в scope builder'а); без подтверждения 18+ — не добавляется.
- `estimate()` учитывает новые слои. Тесты: role-lock, nsfw+18+, nsfw без 18+.
