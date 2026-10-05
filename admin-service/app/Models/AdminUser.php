<?php

declare(strict_types=1);

namespace App\Models;

use MoonShine\Laravel\Models\MoonshineUser;

/**
 * Админ MoonShine. В отличие от vendor-модели, пароль хэшируется cast'ом 'hashed',
 * чтобы seeders/консоль не могли случайно сохранить plaintext (иначе MoonShine падает
 * на Hash::check с "This password does not use the Bcrypt algorithm.").
 */
final class AdminUser extends MoonshineUser
{
    protected $table = 'moonshine_users';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
