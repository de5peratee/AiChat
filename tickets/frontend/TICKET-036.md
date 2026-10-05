# TICKET-036 — Голосовой ввод

```meta
Status: TODO
Sprint: 8
Depends: —
Skills: —
Estimate: S
```

## Цель
Диктовка сообщений в композере: микрофон, живой текст, корректные состояния и понятный фолбэк.

## Контекст (ресёрч)
- В композере кнопка-заглушка `Mic` («Голосовой ввод — v2») — `ChatComposer.vue:48`; API распознавания не используется.

## Объём
1. Композабл `useVoiceInput` (Web Speech API `SpeechRecognition`/`webkitSpeechRecognition`, `lang='ru-RU'`,
   `interimResults`): `supported`, `listening`, `start()`, `stop()`, `error`.
2. Композер: активная кнопка микрофона рядом с отправкой; при диктовке в поле подставляется interim-текст
   (не затирая набранное), по остановке — финальный текст; пульсация/индикатор записи; повторный клик — стоп.
3. Состояния и UX: разрешение микрофона (denied → тост с инструкцией), offline/недоступность API (Firefox/Safari без поддержки) →
   кнопка disabled с подсказкой; лимит 8000 символов соблюдается; отправка после диктовки — обычным Enter/кнопкой.
4. a11y: `aria-pressed`, подписи состояний; остановка при уходе со страницы/смене чата.
5. Vitest: мок SpeechRecognition — старт/стоп, interim+final склеиваются, unsupported → disabled.

## Acceptance Criteria
- [ ] В Chrome/Edge диктовка вставляет текст и не мешает ручному вводу/стримингу.
- [ ] В браузерах без поддержки кнопка скрыта/disabled с объяснением.
- [ ] Ошибки (denied, no-speech) не ломают композер.
- [ ] `npm run typecheck && npm run lint && npm run test` зелёные.

## Follow-ups
- Голосовой ответ (TTS) — отдельный тикет при необходимости.
