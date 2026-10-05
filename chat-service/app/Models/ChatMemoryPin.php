<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ChatMemoryPinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ChatMemoryPin extends Model
{
    /** @use HasFactory<ChatMemoryPinFactory> */
    use HasFactory;

    protected $fillable = [
        'chat_id',
        'content',
        'created_by',
        'is_ai',
    ];

    protected function casts(): array
    {
        return ['is_ai' => 'boolean'];
    }

    /** @return BelongsTo<Chat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }
}
