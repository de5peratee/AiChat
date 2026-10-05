<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\PgTextArray;
use Database\Factories\WorldLoreEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class WorldLoreEntry extends Model
{
    /** @use HasFactory<WorldLoreEntryFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'world_id',
        'title',
        'content',
        'keywords',
        'enabled',
        'always_on',
        'probability',
        'sort_order',
        'priority',
        'group_label',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => PgTextArray::class,
            'enabled' => 'boolean',
            'always_on' => 'boolean',
            'probability' => 'float',
        ];
    }

    /** @return BelongsTo<World, $this> */
    public function world(): BelongsTo
    {
        return $this->belongsTo(World::class);
    }
}
