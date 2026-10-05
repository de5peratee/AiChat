<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * LLM-провайдер реестра (TICKET-025). Токен шифруется cast'ом `encrypted`
 * (ключом ai-orchestrator) и никогда не покидает сервис в открытом виде.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $driver
 * @property string|null $base_url
 * @property string|null $api_key_encrypted
 * @property array<int, string> $models
 * @property string|null $default_model
 * @property bool $is_enabled
 * @property bool $is_default
 * @property int $timeout
 * @property array<string, mixed> $meta
 */
final class LlmProvider extends Model
{
    protected $table = 'llm_providers';

    protected $guarded = [];

    protected $hidden = ['api_key_encrypted', 'meta'];

    protected $appends = ['has_api_key'];

    protected function casts(): array
    {
        return [
            'api_key_encrypted' => 'encrypted',
            'models' => 'array',
            'meta' => 'array',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'timeout' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** Наличие токена без раскрытия значения (для админ-API). */
    public function getHasApiKeyAttribute(): bool
    {
        return filled($this->getRawOriginal('api_key_encrypted'));
    }
}
