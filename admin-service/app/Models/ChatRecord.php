<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Read-only проекция chats из chat_db: связывает жалобы/AI-запросы с диалогами. */
final class ChatRecord extends Model
{
    use SoftDeletes;

    protected $connection = 'chat_db';

    protected $table = 'chats';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['prompt_snapshot', 'settings', 'summary'];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_archived' => 'boolean',
            'last_message_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<PlatformUser, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /** @return BelongsTo<WorldRecord, $this> */
    public function world(): BelongsTo
    {
        return $this->belongsTo(WorldRecord::class, 'world_id');
    }

    /** @return HasMany<MessageRecord, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(MessageRecord::class, 'chat_id');
    }

    public function getMessagesCountAttribute(): int
    {
        return $this->messages()->count();
    }

    public function getLastMessageSnippetAttribute(): string
    {
        $content = $this->messages()->orderByDesc('id')->value('content');

        return is_string($content) && trim($content) !== ''
            ? mb_strimwidth(trim($content), 0, 60, '…')
            : '—';
    }
}
