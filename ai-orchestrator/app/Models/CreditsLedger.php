<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CreditsLedger extends Model
{
    public $timestamps = false;

    protected $table = 'credits_ledger';

    protected $fillable = ['user_id', 'delta', 'reason', 'ref_type', 'ref_id', 'balance_after'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
