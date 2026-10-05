<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Операция над сообщением (TICKET-028): queued → running → done|failed.
 * Хранит идемпотентный operation_id, результат и причину ошибки.
 */
final class MessageOperation extends Model
{
    public const TYPE_REGENERATE = 'regenerate';

    public const TYPE_FORK = 'fork';

    public const TYPE_DELETE = 'delete';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_RUNNING = 'running';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected $table = 'message_operations';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'result' => 'array',
            'attempts' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
