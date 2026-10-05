<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция locations из world_db. */
final class WorldLocationRecord extends Model
{
    protected $connection = 'world_db';

    protected $table = 'locations';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_start' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
