<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $flag @property string $action @property float $score */
final class ModerationRecord extends Model
{
    protected $connection = 'chat_db';

    protected $table = 'moderations';

    public $timestamps = false;

    protected $fillable = ['chat_id', 'message_id', 'flag', 'score', 'action'];

    protected function casts(): array
    {
        return ['score' => 'float', 'created_at' => 'immutable_datetime'];
    }
}
