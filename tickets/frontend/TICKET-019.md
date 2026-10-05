# TICKET-019 — Frontend-каркас: shell + auth + API-клиент

```meta
Status: DONE (2026-10-05, typecheck/lint/build + vitest зелёные; ручной Lighthouse — стенд-шаг)
Sprint: 3
Depends: TICKET-002, TICKET-003, TICKET-005
Skills: clean-code
Estimate: M
```

## Цель
Основа SPA: роутинг, auth, сайдбар, тёмная/светлая тема, responsive-лейаут под desktop + mobile.

## Объём
- `frontend/`: Vue 3 + TS strict + Vite + Pinia + Tailwind + Vue Router + `laravel-echo/pusher-js` + `axios`.
- Роуты: `/login /register /worlds /worlds/new /worlds/:id /chat/:id /settings`, guard (без токена → /login), 404-страница.
- `api/client.ts` (baseURL=gateway, Bearer из localStorage, 401→/login, `X-Request-Id` генерация), сторы `auth` (login/register/me/logout, persist), `worlds` (list/filter/pagination).
- `AppShell`: левый сайдбар 280px collapsible («+ Новый чат», поиск debounce, секция Pinned, «Мои миры», «Последние чаты» (архив скрыт), профиль+тема+план), темная/светлая (класс `dark`, persist), mobile drawer.
- **Ctrl+K-палитра** (паттерн ChatGPT global search): fuzzy-поиск по чатам (`GET /chats/search`) + мирам, клавиатурная навигация ↑/↓/Enter, Esc закрывает; открывается с любого экрана.
- Docker dev `:5173`, `.env.example` (`VITE_API_URL`, `VITE_REVERB_*`).

## Acceptance Criteria
- [ ] login → токен → список миров грузится; reload держит сессию.
- [ ] Lighthouse a11y ≥90; `vue-tsc --noEmit + eslint` чист.
- [ ] Сайдбар collapsible + mobile drawer работают без багов скролла.
- [ ] Ctrl+K ищет чаты и миры с клавиатурной навигацией; пины висят сверху, архив скрыт.


## Итог выполнения
- Дата: 2026-10-05. SPA-каркас: Vue 3 + TS strict + Vite + Pinia + Router + Tailwind + axios + Echo.
- Что сделано: роутер с guard (`requiresAuth`/`guestOnly`) и 404; `api/client.ts` (Bearer из localStorage, 401→logout+redirect, `X-Request-Id`); сторы auth/worlds/chat/realtime/ui; `AppShell` (сайдбар 280px collapsible, mobile drawer, топбар, тема dark/light с persist); Ctrl+K-палитра (debounce 300мс, поиск чатов через `/chats/search` + миров, ↑/↓/Enter/Esc).
- Проверки: `npm run typecheck` (vue-tsc, 0 ошибок), `npm run lint` (0 errors/0 warnings), `npm run build` (собрано), dev-сервер :5173 отвечает 200, CORS-префлайт gateway для :5173 корректен.
- Отклонение: shadcn-vue не подключён (CLI-инициализация интерактивна/недоступна в этой среде) — примитивы (btn/input/card/chip/modal/toasts) сделаны вручную на Tailwind-токенах по гайду роли; Lighthouse/валидный HTML — ручной шаг стенда (headless-браузера в окружении нет).
