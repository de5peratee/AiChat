<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only проекция credit_balances (ai_db): баланс кредитов пользователя. */
final class CreditBalanceRecord extends Model
{
    protected $connection = 'ai_db';

    protected $table = 'credit_balances';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['updated_at' => 'immutable_datetime'];
    }
}
