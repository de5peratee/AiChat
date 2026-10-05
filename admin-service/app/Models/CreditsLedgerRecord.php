<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CreditsLedgerRecord extends Model
{
    protected $connection = 'ai_db';

    protected $table = 'credits_ledger';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
