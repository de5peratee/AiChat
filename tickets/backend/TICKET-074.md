# TICKET-074 — admin: сброс пароля пишет плейнтекст в auth_db

```meta
Status: DONE (2026-10-06, admin 42 passed, pint ok)
Sprint: 21
Depends: —
Skills: clean-code, laravel-specialist
Estimate: XS
```

## Цель
Сброс пароля пользователя из админки должен писать bcrypt-хэш, а не открытый пароль.

## Проблема
`admin-service/app/Http/Controllers/PlatformUserAdminController.php:60-62` присваивает
`$record->password = Str::password(12)` и сохраняет. У модели `PlatformUser` нет каста `hashed`
(в отличие от `AdminUser`), поэтому в `auth_db.users.password` попадает плейнтекст: вход по паролю
ломается, а секрет утекает в БД.

## Объём
1. `PlatformUser::casts()` — добавить `'password' => 'hashed'`.
2. Оставить выдачу временного пароля в тосте (значение известно до сохранения).
3. Тест: после сброса `Hash::check($tmp, DB::table('users')->value('password'))` истинно.

## Acceptance Criteria
- [ ] В БД после сброса — валидный хэш, не равно исходной строке.
- [ ] Найденный при аудите плейнтекст-путь закрыт тестом.
- [ ] admin-сюита зелёная, `pint --test` чист.

## Risk
Низкий. Миграция не нужна — только cast + тест.

## Итог выполнения
- Дата: 2026-10-06.
- `PlatformUser::$casts` получил `'password' => 'hashed'`; тест `test_password_reset_stores_hash_not_plaintext`
  проверяет, что БД хранит валидный хэш, соответствующий показанному временному паролю.
- Проверки: `php artisan test` (42 passed), `pint --test` (ok).
