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

    /** Человекочитаемый объект действия: «ChatRecord #12». */
    public function getSubjectLabelAttribute(): string
    {
        if ($this->subject_type === null) {
            return '—';
        }

        return $this->subject_type.' #'.($this->subject_id ?? '—');
    }
}
