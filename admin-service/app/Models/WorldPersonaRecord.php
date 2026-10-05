<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция personas из world_db. */
final class WorldPersonaRecord extends Model
{
    protected $connection = 'world_db';

    protected $table = 'personas';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['system_prompt'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
