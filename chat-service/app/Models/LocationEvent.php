<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LocationEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class LocationEvent extends Model
{
    /** @use HasFactory<LocationEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'chat_id',
        'from_location_id',
        'to_location_id',
        'trigger',
        'confidence',
        'reason',
        'message_id',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Chat, $this> */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }
}
