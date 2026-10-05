# TICKET-034 — Удаление мира: guard по чатам, очистка, force

```meta
Status: DONE (2026-10-06, тесты: world 77, chat 94, admin 41)
Sprint: 8
Depends: —
Skills: laravel-specialist, clean-code
Estimate: M
```

## Цель
Мир можно изменить/удалить; при наличии чатов система предупреждает и требует осознанного решения;
без чатов — удаление сразу. Чаты не остаются молчаливыми сиротами.

## Контекст (ресёрч)
- `WorldController::destroy` (`world-service:94-104`) удаляет без проверки чатов; `chats_count` не используется;
  soft-delete каскадит персон/локации/лор, но не шары; чаты в chat_db остаются жить (AI отвечает из snapshot).

## Объём
1. world-service `DELETE /worlds/{world}`:
   - без чатов (`chats_count=0` и подтверждение из chat-service) → soft-delete + каскад (включая удаление shares);
   - с чатами и без `?force=1` → **409** `{code:'WORLD_HAS_CHATS', chats_count:N, message}`;
   - `?force=1` → удаляем вместе с чатами: внутренний вызов chat-service
     `DELETE /api/v1/internal/worlds/{world}/chats` (soft-delete всех чатов мира) → затем soft-delete мира.
2. chat-service internal endpoint: soft-delete всех чатов мира + их сообщений, обновление last-*; возврат `{deleted:N}`.
   Идемпотентен (повтор → 0).
3. Защита от гонок: перед удалением — повторная проверка счётчика; актуальность `chats_count` сверяем с chat-service
   (`GET /internal/worlds/{world}/chats-count`), т.к. счётчик может отставать.
4. Admin-service: кнопка «Удалить мир» в деталке (confirm, предупреждение с числом чатов; force — вторым подтверждением), аудит.
5. Тесты: без чатов — 204/200 и каскад; с чатами — 409 + payload; force — чаты soft-deleted, мир soft-deleted, повтор force идемпотентен;
   чужие миры/чужой приватный — 403/404 без утечки.

## API (контракт)
- `DELETE /api/v1/worlds/{id}` → 204 | 409 `{code:'WORLD_HAS_CHATS', chats_count}` | ?force=1 → 204.
- `DELETE /api/v1/internal/worlds/{world}/chats` (internal token) → `{data:{deleted:N}}`.

## Acceptance Criteria
- [ ] Мир без чатов удаляется; шары тоже.
- [ ] С чатами — 409 с числом, UI объясняет (TICKET-035).
- [ ] Force удаляет мир и его чаты согласованно; повтор не ломает данные.
- [ ] `php artisan test` (world, chat, admin) + `pint --test` зелёные.

## Follow-ups
- TICKET-035: модалка удаления на фронте.

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: `WorldDeleter` (актуальный count из chat-service, 409 `WORLD_HAS_CHATS` без force, force — чистка чатов, удаление шар и soft-delete мира); `DELETE /worlds/{world}?force=1`; internal `DELETE /internal/worlds/{world}` (админ); chat-service internal `GET /internal/worlds/{world}/chats-count` и идемпотентный `DELETE /internal/worlds/{world}/chats`; admin-service — кнопка «Удалить мир» в карточке с confirm и аудитом `world_deleted`.
- Проверки: world 77 (+2), chat 94 (+1), admin 41 (+1), pint ok.
- Follow-ups: TICKET-035 — модалка удаления на фронте с числом чатов.
