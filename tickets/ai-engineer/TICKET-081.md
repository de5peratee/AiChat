# TICKET-081 — ai: FormRequest + Service + Resource для admin-провайдеров

```meta
Status: TODO
Sprint: 22
Depends: TICKET-078
Skills: clean-code, laravel-specialist
Estimate: M
```

## Цель
Разгрузить `InternalAdminProviderController` (god-контроллер) до тонких ручек.

## Проблема
`InternalAdminProviderController.php` (~219 строк) держит валидацию, транзакции, инварианты
дефолтного провайдера, редактирование ключа, ping и сброс кэша. `AdminUsageController` держит SQL+кэш.
Валидация везде инлайн, ответы — самодельные массивы.

## Объём
1. `Admin/StoreProviderRequest`, `UpdateProviderRequest` (валидация + `base_url`).
2. `ProviderAdminService` — инварианты дефолта (в транзакции с `lockForUpdate`), redaction, cache flush.
3. `ProviderResource` для ответов; `UsageService` для агрегатов.
4. Тесты перенести/дополнить.

## Acceptance Criteria
- [ ] Контроллер ≤ ~60 строк, только вызов сервиса + ответ.
- [ ] Наружу не утекает `api_key_encrypted`.
- [ ] ai-сюита зелёная.

## Risk
Средний.
