# TICKET-086 — Тесты на закрытые дефекты (media, preview, лимиты, модерация)

```meta
Status: TODO
Sprint: 24
Depends: 073–078
Skills: laravel-specialist
Estimate: M
```

## Цель
Защитить от регрессий все исправленные в Sprint 21 дефекты и закрыть крупные пробелы покрытия.

## Объём
Новые тесты:
- auth: `MediaController` (расширение, kind, ответ 201).
- world: `WorldMediaController` (cover/avatar/location), `PersonaController@update/destroy`,
  preview-IDOR, скрытые сущности в шаре, `slug:null`.
- chat: модерация при edit, `settings` allowlist, лимит с withTrashed, `InternalProviderResetController`.
- ai: null-поля провайдера, slug overflow, SSRF base_url.
- admin: сброс пароля (хэш), модератор не входит в чужой раздел.
- realtime: `broadcasting/auth` end-to-end.

## Acceptance Criteria
- [ ] Каждый закрытый дефект имеет минимум один регрессионный тест.
- [ ] Все сюиты зелёные.

## Risk
Низкий.
