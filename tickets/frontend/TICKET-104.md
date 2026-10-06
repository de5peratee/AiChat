# TICKET-104 — frontend: настройки микрофона + чистка композера

```meta
Status: DONE (2026-10-06)
Sprint: 32
Depends: —
Skills: clean-code
Estimate: S
```

## Объём
1. **Настройки микрофона** (в `SettingsView`, persisted в `ui`-сторе localStorage):
   выбор устройства ввода (`enumerateDevices`), язык распознавания, авто-стоп по тишине,
   чувствительность. Применить в `useVoiceInput`/`ChatComposer`.
2. Учитывать entitlement `voice` (недоступно — disabled с подсказкой).
3. Убрать подсказку «Мир реагирует на ваши слова — попробуйте «иду в тёмный лес».».
4. Полировка строки статуса композера.

## Acceptance Criteria
- [ ] Настройки микрофона сохраняются и применяются.
- [ ] Подсказка удалена.
- [ ] `typecheck/lint/test` зелёные.

## Risk
Низкий: доступность `enumerateDevices` до выдачи разрешения — graceful fallback.

## Итог выполнения
- `ui`-стор: `voice` (lang/deviceId/autoStop) в localStorage; `useVoiceInput` принимает опции.
- Авто-стоп по тишине (~2.5с) через уровень громкости; устройство — в `getUserMedia`.
- Раздел «Микрофон» в настройках (язык, устройство, авто-стоп, запрос доступа); учёт entitlement `voice`.
- Удалена подсказка «Мир реагирует…».
