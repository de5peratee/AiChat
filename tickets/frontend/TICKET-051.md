# TICKET-051 — Конструктор мира: генерация всего + чистый UX

```meta
Status: DONE (2026-10-06, typecheck/lint/vitest 40)
Sprint: 11
Depends: TICKET-040
Skills: —
Estimate: L
```

## Цель
Конструктор создаёт мир за минуты: генерирует лор, правила, персону (характер/питч/гритинги), локации; пустой старт без демо-мусора; живой бюджет токенов.

## Контекст
- Сейчас только «Сгенерировать лор» (`POST /ai/lore-idea`), draft захардкожен, локации/лор при finish — фиксированные строки.
- Рынок 2026: Wilds/Dunia/Youniverse — «мир из одного предложения»: название+жанр → локации+персоны+лор+арт; Teasa — Lorebook always_on; OpenRP — fork мира.

## Объём
1. ai-orchestrator: `POST /api/v1/ai/world-idea {title,genre,tone,field}` где field = description|rules|personality|pitch|greetings|locations|lore; Fake-детерминирован, OpenAI — JSON-mode; gateway проксирует.
2. Frontend `WorldWizardView`:
   - пустой draft (убрать Хранителя/таверну), плейсхолдеры по жанру;
   - кнопки «Сгенерировать» у: описания, правил, характера, питча, гритингов (2), локаций (названия+описания), лора;
   - предпросмотр `WorldPromptPreview` на всех шагах + токен-метр ok/warn/over (hard 2000);
   - шаг 3: редактируемые описания локаций + keywords лора, а не хардкод;
   - `finish` создаёт то что ввёл юзер (без фиксированных «Законов мира»).
3. Деталка мира: кнопка «Догенерировать» для пустых разделов.
4. Тесты: vitest wizard (пустой старт, генерация мокает api, over блокирует finish).

## Acceptance Criteria
- [x] Каждое текстовое поле визарда можно сгенерировать отдельно.
- [x] Пустой старт, finish без хардкода.
- [x] typecheck/lint/vitest зелёные.

## Итог выполнения
- Дата: 2026-10-06. `POST /ai/world-idea {field}` (description/rules/personality/pitch/greetings/locations/lore) + `Prompts::worldIdeaPrompt`; gateway проксирует автоматически. Визард: кнопки генерации у правил/характера/питча/приветствий/локаций/лора, пустой draft, finish создаёт только введённое.
- Проверки: `typecheck` ok, `vitest 40`.

## API (контракт)
- `POST /api/v1/ai/world-idea {title,genre,tone,field,context?}` → `{data:{text:string}}` (200) / 422.
