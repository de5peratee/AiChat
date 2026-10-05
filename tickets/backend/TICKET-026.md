# TICKET-026 — Backoffice: раздел «AI-провайдеры» (MoonShine)

```meta
Status: DONE (2026-10-06, тесты: admin 40 passed, +7 новых)
Sprint: 5
Depends: TICKET-025
Skills: laravel-specialist, clean-code
Estimate: L
```

## Цель
В бекофисе (admin-service) — управление провайдерами: добавление, токены, включение/выключение, дефолт, ping.
Все мутации идут через internal API ai-orchestrator (TICKET-025), чтобы токены шифровались ключом владельца данных.

## Контекст (ресёрч)
- Паттерн ресурса: `CreditsLedgerResource` (только чтение) и `PlatformUserResource` (форма+деталка+действия).
- Кросс-БД проекции: `admin-service/config/database.php:41` (ai_db), модели с `$connection`.
- Действия: `routes/web.php:23-59` + `*AdminController` + `toast` + `AdminActivityLogger`, подтверждения `withConfirm`.
- admin-service уже ходит в другие сервисы с `X-Internal-Token` (`ReportModerator`, cache observers).

## Объём
1. Модель-проекция `App\Models\LlmProviderRecord` (connection `ai_db`, `$timestamps=false`, `$hidden=['api_key_encrypted']`,
   accessor `has_api_key`). Никаких мутаций через модель — только чтение для списка/карточки.
2. Ресурс `LlmProviderResource` (uri `ai-providers`):
   - Index: slug, name, driver (badge), base_url, модели (кол-во), `is_enabled` (Да/Нет), `is_default` (Да/Нет),
     `has_api_key` (Да/Нет), обновлён; фильтры enabled/default/driver. Действий над строками нет (правило индексов).
   - Detail: полные данные + кнопки **Включить/Выключить** (confirm POST), **Сделать дефолтным** (confirm POST, только для enabled),
     **Пинг** (AJAX-модалка с результатом: ok/латентность/model/error), **Редактировать**, **Удалить** (confirm, запрет для default).
   - Form (create/edit): name, driver (Select из зарегистрированных драйверов), base_url, api_key (Password с `eye`,
     при edit — пустое = не менять, hint), models (JSON-список или repeater), default_model, timeout, is_enabled, is_default.
     Секрет наружу не отдаётся — при edit поле всегда пустое.
3. Контроллер `ProviderAdminController` (admin-service): create/update/delete/toggle/setDefault/ping — HTTP-вызовы
   internal API ai-orchestrator с токеном и таймаутом 5 c (ping — 15 c), маппинг ошибок в тосты; каждое действие — в `AdminActivityLogger`.
4. Пункт меню: divider «Система» (или новый divider «AI») — «AI-провайдеры»; доступ только супер-админу (как «Администраторы/Роли»).
5. Тесты admin-service: список/деталка рендерятся; действия зовут internal API (`Http::fake`, проверка URL/тела);
   ошибка ai-orchestrator → error-тост, страница не падает; секрет не утекает в HTML.

## API ai-orchestrator (потребитель TICKET-025)
`GET/POST/PATCH/DELETE /api/v1/internal/admin/providers`, `POST .../{id}/toggle|set-default|ping`.

## Acceptance Criteria
- [ ] Супер-админ видит раздел, создаёт openai-compatible провайдера, включает, ставит дефолтным, пингует, выключает.
- [ ] Токен можно задать/заменить, но нигде не отображается после сохранения.
- [ ] Выключение/удаление default блокируется понятным тостом.
- [ ] Ping показывает ok + латентность или ошибку провайдера.
- [ ] Модератор раздел не видит; прямые действия → 403 (русская страница).
- [ ] `php artisan test` + `pint --test` зелёные (admin).

## Follow-ups
- TICKET-027: консьюмер — выбор провайдера пользователем и сброс на дефолт.

## Итог выполнения
- Дата: 2026-10-06.
- Что сделано: модель-проекция `LlmProviderRecord` (ai_db, без расшифровки секретов); `ProviderAdminClient` (internal API ai-orchestrator, ошибки — человекочитаемые); контроллер действий (store/update/toggle/default/ping/destroy/cache-clear) с аудитом `ai_provider_*`; ресурс `AiProviderResource` (Index+Detail) — действия только в карточке, создание/обслуживание — глобальными кнопками; модалки редактирования с предзаполнением; политика `AiProviderPolicy` (только супер-админ, модератору 403); пункт меню в «Системе»; русские подписи драйверов и действий.
- Проверки: `php artisan test` (40 passed, 212 assertions), `pint --test` ok; живой прогон: index/detail 200, ping fake через UI → аудит «Пинг AI-провайдера #1: ok».
- Follow-ups: TICKET-027 — выбор провайдера пользователем и сброс на дефолт при выключении.
