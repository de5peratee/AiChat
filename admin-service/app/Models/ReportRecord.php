<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property int $id @property string $status @property string $subject_type @property int $subject_id @property int $reporter_id */
final class ReportRecord extends Model
{
    protected $connection = 'chat_db';

    protected $table = 'reports';

    protected $fillable = ['reporter_id', 'subject_type', 'subject_id', 'reason', 'details', 'status'];

    protected $appends = ['subject_label', 'subject_url'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<PlatformUser, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'reporter_id');
    }

    /** Человекочитаемый объект жалобы — связывает отчёт с миром/чатом/сообщением. */
    public function getSubjectLabelAttribute(): string
    {
        return match ($this->subject_type) {
            'world' => (string) (WorldRecord::query()->whereKey($this->subject_id)->value('title') ?? "Мир #{$this->subject_id}"),
            'chat' => (string) (ChatRecord::query()->whereKey($this->subject_id)->value('title') ?? "Чат #{$this->subject_id}"),
            'message' => $this->messageLabel(),
            default => '#'.$this->subject_id,
        };
    }

    /** Ссылка на карточку объекта, если её есть куда вести. */
    public function getSubjectUrlAttribute(): ?string
    {
        $chatId = match ($this->subject_type) {
            'chat' => (int) $this->subject_id,
            'message' => MessageRecord::query()->whereKey($this->subject_id)->value('chat_id'),
            default => null,
        };

        if ($chatId) {
            return route('moonshine.resource.page', [
                'resourceUri' => 'chats', 'pageUri' => 'detail', 'resourceItem' => $chatId,
            ]);
        }

        if ($this->subject_type === 'world') {
            return route('moonshine.resource.page', [
                'resourceUri' => 'worlds', 'pageUri' => 'detail', 'resourceItem' => $this->subject_id,
            ]);
        }

        return null;
    }

    private function messageLabel(): string
    {
        $content = MessageRecord::query()->whereKey($this->subject_id)->value('content');
        if (! is_string($content) || trim($content) === '') {
            return "Сообщение #{$this->subject_id}";
        }

        return 'Сообщение: «'.mb_strimwidth(trim($content), 0, 40, '…').'»';
    }
}
