# TICKET-075 — world: IDOR в preview шаблона + скрытые сущности в публичном шаринге

```meta
Status: DONE (2026-10-06, world 86 passed, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: S
```

## Цель
Закрыть утечку приватного контента чужих миров и вернуть фильтр скрытых сущностей в публичном просмотре.

## Проблема
- `world-service/app/Http/Controllers/PromptTemplateController.php:87-115` (`preview`) грузит
  `World::findOrFail($data['world_id'])` и `Persona` **без проверки политики** — любой авторизованный
  пользователь читает лор/правила и `definition` любого приватного мира (IDOR).
- `world-service/app/Http/Controllers/WorldShareController.php:57-75` (`show`) не проверяет
  `is_hidden` у мира и не фильтрует `is_hidden` персоны, в отличие от `PersonaController::index`.

## Объём
1. `prompt-templates/{t}/preview`: `Gate::forUser($identity)->authorize('view', $world)` и на персону.
2. `WorldShareController::show`: 404 для `is_hidden` мира; исключить скрытые персоны из выдачи.
3. Тесты: чужой приватный preview → 403/404; скрытая персона не попадает в `/s/{token}`.

## Acceptance Criteria
- [ ] Preview чужого приватного мира недоступен.
- [ ] Скрытый мир/персона не отдаются публичным шарингом.
- [ ] world-сюита зелёная, `pint --test` чист.

## Risk
Низкий; поведение для владельца не меняется.

## Итог выполнения
- Дата: 2026-10-06.
- `PromptTemplateController::preview` — `Gate::authorize('view', world/persona)` (закрыт IDOR).
- `WorldShareController::show` — 404 для скрытого/удалённого мира, скрытые персоны исключены.
- Тесты: `test_preview_foreign_private_world_forbidden`, `test_preview_hidden_public_world_forbidden`,
  `test_hidden_world_share_returns_404`, `test_hidden_persona_absent_from_public_share`.
- Проверки: world 86 passed, `pint --test` ok.
