<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Moderation extends Model
{
    public $timestamps = false;

    protected $fillable = ['chat_id', 'message_id', 'flag', 'score', 'action'];

    protected function casts(): array
    {
        return ['score' => 'float', 'created_at' => 'immutable_datetime'];
    }
}
