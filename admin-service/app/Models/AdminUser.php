<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;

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

    /** @return BelongsTo<MoonshineUserRole, $this> */
    public function moonshineUserRole(): BelongsTo
    {
        return $this->belongsTo(MoonshineUserRole::class, 'moonshine_user_role_id');
    }

    /** Полные права: управление администраторами, настройки, обслуживание. */
    public function isSuperAdmin(): bool
    {
        return $this->moonshineUserRole?->name === 'Admin';
    }
}
