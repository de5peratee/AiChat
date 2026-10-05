<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'world_id',
        'name',
        'slug',
        'description',
        'image_url',
        'entry_condition',
        'sort_order',
        'is_start',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_start' => 'boolean',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Только одна стартовая локация на мир (тикет 007)
        self::saving(function (Location $location): void {
            if ($location->is_start && $location->isDirty('is_start')) {
                static::where('world_id', $location->world_id)
                    ->whereKeyNot($location->getKey())
                    ->where('is_start', true)
                    ->update(['is_start' => false]);
            }
        });
    }

    /** @return BelongsTo<World, $this> */
    public function world(): BelongsTo
    {
        return $this->belongsTo(World::class);
    }
}
