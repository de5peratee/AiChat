<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция world_lore_entries из world_db. */
final class WorldLoreRecord extends Model
{
    protected $connection = 'world_db';

    protected $table = 'world_lore_entries';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'always_on' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
