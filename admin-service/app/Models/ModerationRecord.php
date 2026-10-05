<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property string $flag @property string $action @property float $score */
final class ModerationRecord extends Model
{
    protected $connection = 'chat_db';

    protected $table = 'moderations';

    public $timestamps = false;

    protected $fillable = ['chat_id', 'message_id', 'flag', 'score', 'action'];

    protected $appends = ['message_label'];

    /** Сниппет сообщения, к которому относится вердикт модерации. */
    public function getMessageLabelAttribute(): string
    {
        $content = $this->message?->content;
        if (! is_string($content) || trim($content) === '') {
            return '—';
        }

        return '«'.mb_strimwidth(trim($content), 0, 36, '…').'»';
    }

    protected function casts(): array
    {
        return ['score' => 'float', 'created_at' => 'immutable_datetime'];
    }

    /** Полный текст сообщения для карточки срабатывания. */
    public function getMessageContentAttribute(): string
    {
        $content = $this->message?->content;

        return is_string($content) && trim($content) !== '' ? trim($content) : '—';
    }

    /** @return BelongsTo<ChatRecord, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(ChatRecord::class, 'chat_id');
    }

    /** @return BelongsTo<MessageRecord, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(MessageRecord::class, 'message_id');
    }
}
