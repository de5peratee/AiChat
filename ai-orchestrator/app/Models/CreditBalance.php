<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CreditBalance extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'balance', 'updated_at'];

    protected function casts(): array
    {
        return ['updated_at' => 'immutable_datetime'];
    }
}
