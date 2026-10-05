<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Report extends Model
{
    public const SUBJECTS = ['world', 'persona', 'chat', 'message'];

    public const REASONS = ['spam', 'abuse', 'illegal', 'nsfw_mislabeled', 'other'];

    public const STATUSES = ['open', 'approved', 'rejected'];

    protected $fillable = [
        'reporter_id',
        'subject_type',
        'subject_id',
        'reason',
        'details',
        'status',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
