<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property int|null $user_id */
final class AiRequest extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'chat_id',
        'message_id',
        'user_id',
        'provider',
        'model',
        'purpose',
        'tokens_in',
        'tokens_out',
        'latency_ms',
        'status',
        'error',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
