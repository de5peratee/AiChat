<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only проекция реестра LLM-провайдеров (ai_db.llm_providers, TICKET-025).
 * Секрет зашифрован ключом ai-orchestrator — здесь видим только факт наличия токена.
 */
final class LlmProviderRecord extends Model
{
    protected $connection = 'ai_db';

    protected $table = 'llm_providers';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['api_key_encrypted'];

    protected $appends = ['has_api_key', 'models_list', 'models_text'];

    protected function casts(): array
    {
        return [
            'models' => 'array',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'timeout' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function getHasApiKeyAttribute(): bool
    {
        return filled($this->attributes['api_key_encrypted'] ?? null);
    }

    /** @return list<string> */
    public function getModelsListAttribute(): array
    {
        return array_values(array_filter((array) $this->models, static fn ($model): bool => is_string($model) && $model !== ''));
    }

    public function getModelsTextAttribute(): string
    {
        return implode(', ', $this->models_list);
    }
}
