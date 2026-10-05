<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AiRequestRecord extends Model
{
    protected $connection = 'ai_db';

    protected $table = 'ai_requests';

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
