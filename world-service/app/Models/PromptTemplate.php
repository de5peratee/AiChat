<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PromptTemplateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class PromptTemplate extends Model
{
    /** @use HasFactory<PromptTemplateFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'system_prompt_body',
        'temperature',
        'top_p',
        'max_tokens',
        'model',
        'few_shot_examples',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'float',
            'top_p' => 'float',
            'few_shot_examples' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->owner_id === $userId && ! $this->is_system;
    }

    /** @param Builder<PromptTemplate> $query */
    public function scopeVisibleTo(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId): void {
            $q->where('is_system', true)->orWhere('owner_id', $userId);
        });
    }
}
