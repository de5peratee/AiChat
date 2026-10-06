<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'chat_id',
        'role',
        'content',
        'tokens_in',
        'tokens_out',
        'model_used',
        'client_message_id',
        'status',
        'parent_id',
        'variant_index',
        'rating',
        'error',
        'superseded_by',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'variant_index' => 'integer',
        ];
    }

    /** @return BelongsTo<Chat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    /** @return BelongsTo<Message, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Message, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @param Builder<Message> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['superseded']);
    }

    /** @param Builder<Message> $query */
    public function scopeActiveVariants(Builder $query): Builder
    {
        // Активен либо не-assistant, либо последний НЕ-архивный вариант в своей цепочке.
        // Учёт superseded важен: при выборе более ранней ветки поздние варианты уходят в архив,
        // и активным становится выбранный (даже если его variant_index не максимальный).
        return $query->where(function (Builder $q): void {
            $q->where('role', '!=', 'assistant')
                ->orWhereRaw('variant_index = (select max(m2.variant_index) from messages m2 where m2.parent_id = messages.parent_id and m2.deleted_at is null and m2.status <> \'superseded\')');
        });
    }

    /** @param Builder<Message> $query */
    public function scopeForChat(Builder $query, int $chatId): Builder
    {
        return $query->where('chat_id', $chatId);
    }
}
