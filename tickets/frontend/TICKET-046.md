# TICKET-046 — Выбор модели ИИ только в двух местах: настройки и мини-панель чата

```meta
Status: DONE (2026-10-06, chat 94/95, vitest 37, smoke 65)
Sprint: 9
Depends: TICKET-027, TICKET-042, TICKET-045
Skills: —
Estimate: M
```

## Цель
Модель ИИ пользователь выбирает **только** в настройках (по умолчанию) и в мини-панели под чатом; больше нигде.

## Контекст (ресёрч)
- В `RightPanel` был свой селект модели, построенный из `templates.map(t => t.model)` — это не список провайдеров.
- В конструкторе промптов модель была отдельным `<select>` — по требованию убираем.
- Пользовательской модели по умолчанию не существовало.

## Объём
1. Backend: `StoreChatRequest` принимает `model`; `ChatService::create` перекрывает `snapshot.params.model`.
2. `ui` store: `defaultModel` (+ `setDefaultModel`, localStorage `aichat.model`).
3. `chat` store: `createChat()` применяет модель по умолчанию к новым чатам; `updateChatSettings` принимает `model`.
4. `ChatModelBar.vue` — мини-панель под композером: выбор модели чата (из провайдеров), PATCH при смене.
5. `SettingsView`: раздел «Модель» — выбор модели по умолчанию.
6. `RightPanel`: селект модели убран; `PromptsView`: модель не выбирается (наследуется/дефолт).
7. Создание чатов (сайдбар, деталка мира, визард) — через `chat.createChat` с моделью по умолчанию.
8. Тест `ChatTest::test_store_with_explicit_model_overrides_template`.

## Acceptance Criteria
- [x] Модель выбирается в настройках и в мини-панели чата; в других местах выбора нет.
- [x] Новая модель применяется к чату (snapshot) и к новым чатам (дефолт).
- [x] chat 95 passed, pint PASS, vitest 37, smoke 65.

## Итог выполнения
- Дата: 2026-10-06. Обновлены chat-service (create/model), `ui.ts`, `chat.ts`, `ChatModelBar`, `ChatView`,
  `RightPanel`, `SettingsView`, `PromptsView`, `AppSidebar`, `WorldDetailView`, `WorldWizardView`.
