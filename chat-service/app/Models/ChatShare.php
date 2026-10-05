<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ChatShareFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ChatShare extends Model
{
    /** @use HasFactory<ChatShareFactory> */
    use HasFactory;

    protected $fillable = [
        'chat_id',
        'share_token',
        'created_by',
        'expires_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** @return BelongsTo<Chat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }
}
