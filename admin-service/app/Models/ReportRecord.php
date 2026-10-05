<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property int $id @property string $status @property string $subject_type */
final class ReportRecord extends Model
{
    protected $connection = 'chat_db';

    protected $table = 'reports';

    protected $fillable = ['reporter_id', 'subject_type', 'subject_id', 'reason', 'details', 'status'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
