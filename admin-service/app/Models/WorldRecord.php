<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Read-only проекция worlds из world_db: имена миров в связях админки. */
final class WorldRecord extends Model
{
    protected $connection = 'world_db';

    protected $table = 'worlds';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['system_prompt', 'rules', 'description', 'prompt_template_id'];

    protected function casts(): array
    {
        return [
            'nsfw' => 'boolean',
            'is_featured' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<PlatformUser, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'owner_id');
    }

    /** @return HasMany<WorldPersonaRecord, $this> */
    public function personas(): HasMany
    {
        return $this->hasMany(WorldPersonaRecord::class, 'world_id');
    }

    /** @return HasMany<WorldLocationRecord, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(WorldLocationRecord::class, 'world_id');
    }

    /** @return HasMany<WorldLoreRecord, $this> */
    public function loreEntries(): HasMany
    {
        return $this->hasMany(WorldLoreRecord::class, 'world_id');
    }

    /** @return HasMany<ChatRecord, $this> */
    public function chats(): HasMany
    {
        return $this->hasMany(ChatRecord::class, 'world_id');
    }

    public function getPersonasCountAttribute(): int
    {
        return $this->personas()->count();
    }

    public function getLocationsCountAttribute(): int
    {
        return $this->locations()->count();
    }

    public function getLoreCountAttribute(): int
    {
        return $this->loreEntries()->count();
    }

    /** Чаты мира (id, название, архив) — текстом для карточки. */
    public function getChatsListAttribute(): string
    {
        $rows = $this->chats()->orderByDesc('id')->limit(8)->get();
        if ($rows->isEmpty()) {
            return 'Чатов нет';
        }

        return $rows
            ->map(fn (ChatRecord $chat): string => sprintf(
                '#%d «%s»%s',
                (int) $chat->getKey(),
                (string) $chat->title,
                $chat->is_archived ? ' (архив)' : '',
            ))
            ->implode("\n");
    }
}
