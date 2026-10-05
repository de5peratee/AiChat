<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CreditsLedgerRecord extends Model
{
    protected $connection = 'ai_db';

    protected $table = 'credits_ledger';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<PlatformUser, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'user_id');
    }

    /** Текущий баланс пользователя (для колонки списка). */
    public function getUserBalanceAttribute(): int
    {
        return (int) (CreditBalanceRecord::query()->where('user_id', $this->user_id)->value('balance') ?? 0);
    }
}
