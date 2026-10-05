<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\UserPersonaObserver;
use Database\Factories\UserPersonaFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(UserPersonaObserver::class)]
final class UserPersona extends Model
{
    /** @use HasFactory<UserPersonaFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'details',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
