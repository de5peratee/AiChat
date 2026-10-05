<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\PgTextArray;
use Database\Factories\PersonaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Persona extends Model
{
    /** @use HasFactory<PersonaFactory> */
    use HasFactory, SoftDeletes;

    public const DEFAULT_GREETING = 'Оглядись и расскажи, где ты…';

    protected $fillable = [
        'world_id',
        'name',
        'tagline',
        'tags',
        'avatar_url',
        'description',
        'personality',
        'speaking_style',
        'backstory',
        'relationships',
        'behavioral_rules',
        'definition',
        'dialogue_examples',
        'greetings',
        'voice_notes',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'tags' => PgTextArray::class,
            'dialogue_examples' => 'array',
            'greetings' => 'array',
            'is_hidden' => 'boolean',
        ];
    }

    /** @return BelongsTo<World, $this> */
    public function world(): BelongsTo
    {
        return $this->belongsTo(World::class);
    }
}
