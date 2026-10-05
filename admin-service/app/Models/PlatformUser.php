<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция users из auth_db (пароль скрыт). */
final class PlatformUser extends Model
{
    protected $connection = 'auth_db';

    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = ['email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['age_confirmed' => 'boolean', 'is_admin' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
