# TICKET-052 — Селекты в едином дизайне (UiSelect)

```meta
Status: TODO
Sprint: 11
Depends: TICKET-040
Skills: —
Estimate: M
```

## Цель
Все `<select class="input">` выглядят как часть glass-дизайна, а не как системные дропдауны: единый компонент, тёмная/светлая тема, палитры, a11y.

## Контекст
- Сейчас 17 нативных селектов в 9 файлах (визард, деталка, сетка, drawer, ChatModelBar, провайдер, шаблон, промпты, шаринг).
- Дизайн: бело-glass, accent blue→sky, радиусы 12-22, только SVG lucide, скелетоны.

## Объём
1. Новый `frontend/src/components/UiSelect.vue`: trigger-кнопка (ChevronDown, clearable?, disabled), popover-список (Check у выбранного, EmptyState), keyboard (Enter/Space/Esc/стрелки), `aria-expanded/combobox`,outside-click, Teleport не нужен (в потоке), стили под тему/палитры.
2. Замена во всех местах: wizard (genre/tone/visibility), WorldDetail edit + personaForChat, WorldsView фильтр, WorldEditDrawer, Settings model, ChatModelBar, ChatSettingsDrawer provider, RightPanel template, Prompts previewWorld, SharedWorld persona.
3. `ChatModelBar`: недоступная текущая модель — опция «(текущая)» + хинт, а не молчаливый сброс.
4. Тесты: vitest UiSelect (открытие/выбор/keyboard/disabled) + замена не ломает stores.

## Acceptance Criteria
- [ ] Ни одного `<select class="input">` в src (кроме нативного в тестах).
- [ ] Клавиатура + скринридер работают, темы/палитры не ломают контраст.
- [ ] typecheck/lint/vitest зелёные.

## API (контракт)
Без изменений.
