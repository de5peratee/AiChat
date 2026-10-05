<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Read-only проекция messages из chat_db: контекст flagged-сообщений. */
final class MessageRecord extends Model
{
    protected $connection = 'chat_db';

    protected $table = 'messages';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<ChatRecord, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(ChatRecord::class, 'chat_id');
    }
}
