<?php

declare(strict_types=1);

namespace App\Models;

use App\Auth\ServiceIdentity;
use Database\Factories\ChatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Chat extends Model
{
    /** @use HasFactory<ChatFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'world_id',
        'persona_id',
        'prompt_template_id',
        'title',
        'current_location_id',
        'prompt_snapshot',
        'summary',
        'summary_upto_message_id',
        'settings',
        'is_pinned',
        'is_archived',
        'last_message_at',
    ];

    /** Настройки контекста: дефолты config/context.php + переопределения чата. */
    public function contextSettings(): array
    {
        $defaults = (array) config('context');
        $overrides = (array) ($this->settings['context'] ?? []);

        return array_merge($defaults, array_intersect_key($overrides, $defaults));
    }

    /**
     * Оставляет только известные ключи settings (provider/context) — для внешних данных (импорт),
     * чтобы произвольный JSON не превращался в mass-assignment.
     *
     * @param  array<string, mixed>|null  $raw
     * @return array<string, mixed>
     */
    public static function sanitizeSettings(?array $raw): array
    {
        $raw ??= [];
        $clean = [];

        if (array_key_exists('provider', $raw)) {
            $clean['provider'] = $raw['provider'] === null ? null : (string) $raw['provider'];
        }

        if (isset($raw['context']) && is_array($raw['context'])) {
            $context = array_intersect_key($raw['context'], (array) config('context'));
            if ($context !== []) {
                $clean['context'] = $context;
            }
        }

        return $clean;
    }

    protected function casts(): array
    {
        return [
            'prompt_snapshot' => 'array',
            'settings' => 'array',
            'is_pinned' => 'boolean',
            'is_archived' => 'boolean',
            'last_message_at' => 'immutable_datetime',
        ];
    }

    public function isOwnedBy(?ServiceIdentity $identity): bool
    {
        return $identity !== null && (int) $this->user_id === $identity->id;
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** @return HasMany<ChatShare, $this> */
    public function shares(): HasMany
    {
        return $this->hasMany(ChatShare::class);
    }

    /** @return HasMany<LocationEvent, $this> */
    public function locationEvents(): HasMany
    {
        return $this->hasMany(LocationEvent::class);
    }

    /** @return HasMany<ChatMemoryPin, $this> */
    public function pins(): HasMany
    {
        return $this->hasMany(ChatMemoryPin::class);
    }
}
