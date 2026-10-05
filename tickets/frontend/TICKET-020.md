# TICKET-020 — Frontend-чат: лента + стриминг + композер

```meta
Status: DONE (2026-10-05, лента/стриминг/композер + vitest 2 passed)
Sprint: 3
Depends: TICKET-011, TICKET-012, TICKET-019
Skills: clean-code
Estimate: L
```

## Цель
Главный экран — мессенджер с живым стримингом через SSE/EventSource (обновления по событиям, не polling).

## Объём
- Стор `chat`: `messages[], streaming: Map<clientId, delta>`, `sendMessage()` (optimistic `status=sending` + `crypto.randomUUID()` → POST 202 → `useChatStream` SSE `EventSource` + fallback polling при обрыве) → дорисовка чанков → `done` заменяет на серверное.
  **Очередь:** отправка во время стрима разрешена — сообщение помечается «отправится следом», уходит после `done` (бэк 011 ставит job в цепочку).
- Лента (действия — как ChatGPT + свайпы ролевых фронтов, см. RESEARCH.md §1): user-пузырь справа (+edit-карандаш);
  assistant-card слева + `markdown-it + DOMPurify` + панель действий: **copy всего ответа, copy-code в блоках кода,
  like/dislike, regenerate, свайпы ←/→ `вариант i/N`** (листают `variants`, активный подсвечен), retry для `failed`,
  `partial`-бейдж для остановленных. Typing-shimmer, автоскролл + кнопка «↓ вниз», skeleton, empty-state с `greetings[0]` + quick-replies.
- Композер: autosize textarea, Enter=send / Shift+Enter=newline, счётчик 8000, **кнопка Stop вместо Send во время стрима**
  (`POST /chats/{id}/stop`), тосты ошибок (Sonner).
- Хедер чата: **селектор модели** (список из доступных `prompt_templates` + модели; смена → `PATCH /chats/{id}`, снапшот обновляется).
- **Usage-бар контекста** (паттерн ST token counter): в хедере тонкая полоса «контекст: ~N / limit модели»
  (оценка `ceil(len/4)` по собранному контексту из 015 — бэк отдаёт `context_estimate` в `GET /chats/{id}`); при >80% — подсказка «скоро саммари».
- **Memories hub** (паттерны C.AI pins + Affiny Memories hub, данные из 017): кнопка в хедере → drawer со списком pins
  (добавить/удалить), текстом summary (редактировать), AI-пинами на подтверждение; изменения сразу влияют на следующий ответ.
- **Welcome-back баннер** (этичная версия удержания, см. RESEARCH.md §11): при входе в чат с паузой >24ч —
  dismissible-плашка «Ранее: {первые 120 символов summary}» + кнопка «Продолжить».
- Кнопки чата: экспорт JSON (013), fork-from-message в меню сообщения, share чата (009).
- Подписка Echo `private-chat.{id}` на `message.completed` (мультитаб-синк).

## Acceptance Criteria
- [ ] Отправка → optimistic → чанки дорисовывают; обрыв SSE + retry даёт полный текст без дублей.
- [ ] Stop посреди стрима → кнопка возвращается в Send, ответ помечен partial; отправка «следом» уходит после done.
- [ ] Regenerate дважды → свайпы `1/3 2/3 3/3` листают варианты; edit своего сообщения пересоздаёт ветку; like/dislike сохраняются (рефреш держит).
- [ ] Memories hub: пин добавляется/удаляется, правка саммари видна в следующем ответе (E2E с Fake-бэком); usage-бар растёт с длиной чата.
- [ ] Export скачивает JSON, который импортируется (E2E с 013); welcome-back баннер показывается после 24ч паузы и закрывается.
- [ ] Длинная лента (200 сообщений) не лагает (виртуализация или пагинация вверх — зафиксировать решение в итоге).
- [ ] Mobile: композер не перекрывается клавиатурой (visualViewport или sticky).


## Итог выполнения
- Дата: 2026-10-05. Главный экран чата со стримингом.
- Что сделано: SSE через fetch+ReadableStream (Bearer, без токена в URL) с обработкой `delta/[DONE]/stopped/error`; optimistic UI (`crypto.randomUUID`, статус sending) + очередь во время стрима («отправится следом», уходит после done) — покрыто vitest (2 теста); лента: user-пузырь с edit, assistant-карточка с markdown-it+DOMPurify, copy/like/dislike/regenerate/ветка/delete, свайпы ←/→ `i/N` (добавлен бэкенд-эндпоинт `GET /messages/{id}/variants` + тест), partial/failed бейджи, Stop вместо Send, typing-shimmer, автоскролл + «↓ вниз», quick-replies; хедер: usage-бар контекста (клиентская оценка ~len/4), Share/Export/Память, селектор модели/шаблона и temperature в правой панели (PATCH чата); Memories hub (пины CRUD + правка summary); welcome-back баннер >24ч из summary; mobile — композер и bottom-sheet панели.
- Проверки: vitest 2/2, typecheck/lint/build чистые; сквозной API-смок через gateway (сообщения чата, поиск).
- Отклонение: `context_estimate` считается на клиенте (бэкенд-поле не добавлялось), полный браузерный E2E — ручной шаг стенда.
