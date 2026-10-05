<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция user_personas из auth_db. */
final class UserPersonaRecord extends Model
{
    protected $connection = 'auth_db';

    protected $table = 'user_personas';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
