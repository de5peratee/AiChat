<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_url',
        'plan',
        'age_confirmed',
        'is_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'age_confirmed' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /** @return HasMany<UserPersona, $this> */
    public function personas(): HasMany
    {
        return $this->hasMany(UserPersona::class);
    }

    public function defaultPersona(): ?UserPersona
    {
        return $this->personas()->where('is_default', true)->first()
            ?? $this->personas()->oldest()->first();
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
