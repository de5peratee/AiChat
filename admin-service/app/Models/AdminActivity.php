<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Журнал действий администраторов (admin_db). */
final class AdminActivity extends Model
{
    public $timestamps = false;

    protected $table = 'admin_activity';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'immutable_datetime'];
    }

    private const SUBJECT_LABELS = [
        PlatformUser::class => 'Пользователь',
        WorldRecord::class => 'Мир',
        ChatRecord::class => 'Чат',
        ReportRecord::class => 'Жалоба',
        AdminUser::class => 'Администратор',
    ];

    /** Метаданные действия — читаемым JSON для карточки. */
    public function getMetaTextAttribute(): string
    {
        return empty($this->meta)
            ? '—'
            : (string) json_encode($this->meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /** Человекочитаемый объект действия: «Чат #12». */
    public function getSubjectLabelAttribute(): string
    {
        if ($this->subject_type === null) {
            return '—';
        }

        $label = self::SUBJECT_LABELS[$this->subject_type] ?? class_basename($this->subject_type);

        return $label.' #'.($this->subject_id ?? '—');
    }
}
