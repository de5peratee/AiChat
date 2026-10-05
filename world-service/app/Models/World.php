<?php

declare(strict_types=1);

namespace App\Models;

use App\Auth\ServiceIdentity;
use App\Casts\PgTextArray;
use Database\Factories\WorldFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class World extends Model
{
    /** @use HasFactory<WorldFactory> */
    use HasFactory, SoftDeletes;

    public const GENRES = ['fantasy', 'scifi', 'cyberpunk', 'horror', 'romance', 'history', 'custom'];

    public const VISIBILITIES = ['private', 'public', 'unlisted'];

    protected $fillable = [
        'owner_id',
        'title',
        'tagline',
        'genre',
        'tags',
        'description',
        'rules',
        'tone',
        'system_prompt',
        'cover_image_url',
        'visibility',
        'nsfw',
        'is_featured',
        'is_hidden',
        'chats_count',
    ];

    protected function casts(): array
    {
        return [
            'tags' => PgTextArray::class,
            'nsfw' => 'boolean',
            'is_featured' => 'boolean',
            'is_hidden' => 'boolean',
        ];
    }

    public function isOwnedBy(?ServiceIdentity $identity): bool
    {
        return $identity !== null && ($identity->id === (int) $this->owner_id || $identity->isAdmin);
    }

    protected static function booted(): void
    {
        // Soft delete мира каскадит связанные сущности на уровне приложения
        // (DB FK cascade сработает только при forceDelete).
        self::deleting(function (World $world): void {
            if (! $world->isForceDeleting()) {
                $world->personas()->delete();
                $world->locations()->delete();
                $world->loreEntries()->delete();
            }
        });
    }

    /** @return HasMany<Persona, $this> */
    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class);
    }

    /** @return HasMany<Location, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    /** @return HasMany<WorldLoreEntry, $this> */
    public function loreEntries(): HasMany
    {
        return $this->hasMany(WorldLoreEntry::class);
    }

    /** @return HasMany<WorldShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(WorldShare::class);
    }

    /** @param Builder<World> $query */
    public function scopeVisibleTo(Builder $query, ?ServiceIdentity $identity): Builder
    {
        return $query->where(function (Builder $q) use ($identity): void {
            // Скрытое по жалобам (is_hidden) не показываем публично, владелец видит своё
            $q->where(function (Builder $public): void {
                $public->where('visibility', 'public')->where('is_hidden', false);
            });
            if ($identity !== null) {
                $q->orWhere('owner_id', $identity->id);
            }
        });
    }

    /** @param Builder<World> $query */
    public function scopeWithTag(Builder $query, string $tag): Builder
    {
        return $query->whereRaw('tags @> ?::text[]', ['{'.$tag.'}']);
    }

    /** @param Builder<World> $query */
    public function scopeSearch(Builder $query, string $text): Builder
    {
        $text = trim($text);
        if ($text === '') {
            return $query;
        }

        // FTS; при пустом tsquery (стоп-слова) — fallback ILIKE
        return $query->where(function (Builder $q) use ($text): void {
            $q->whereRaw("search_tsv @@ plainto_tsquery('english', ?)", [$text])
                ->orWhere(function (Builder $qq) use ($text): void {
                    $qq->whereRaw("plainto_tsquery('english', ?) = ''::tsquery", [$text])
                        ->where(function (Builder $qqq) use ($text): void {
                            $like = '%'.$text.'%';
                            $qqq->where('title', 'ILIKE', $like)
                                ->orWhere('tagline', 'ILIKE', $like)
                                ->orWhere('description', 'ILIKE', $like);
                        });
                });
        });
    }
}
