<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Location;
use App\Models\Persona;
use App\Models\World;
use App\Models\WorldLoreEntry;
use App\Models\WorldShare;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class WorldShareService
{
    public function createShare(World $world, int $createdBy, string $permission, ?string $expiresAt): WorldShare
    {
        // Один активный шар на мир: перевыпуск отзывает старые токены
        $world->shares()->delete();

        return $world->shares()->create([
            'share_token' => Str::random(32),
            'permission' => $permission,
            'created_by' => $createdBy,
            'expires_at' => $expiresAt,
        ]);
    }

    public function revoke(World $world): void
    {
        $world->shares()->delete();
    }

    /**
     * Клонирование мира (Fork): world + personas + locations + lore 1-в-1.
     * MVP — синхронно в транзакции (в v2 — Job ForkWorld для больших миров).
     */
    public function fork(World $source, int $newOwnerId): World
    {
        return DB::transaction(function () use ($source, $newOwnerId): World {
            $copy = World::create([
                'owner_id' => $newOwnerId,
                'title' => 'Копия: '.$source->title,
                'tagline' => $source->tagline,
                'genre' => $source->genre,
                'tags' => $source->tags,
                'description' => $source->description,
                'rules' => $source->rules,
                'tone' => $source->tone,
                'system_prompt' => WorldService::buildSystemPrompt($source),
                'cover_image_url' => $source->cover_image_url,
                'visibility' => 'private',
                'nsfw' => $source->nsfw,
            ]);

            foreach ($source->personas()->get() as $persona) {
                Persona::create([
                    ...$persona->only([
                        'name', 'tagline', 'tags', 'avatar_url', 'description', 'personality',
                        'speaking_style', 'backstory', 'relationships', 'behavioral_rules',
                        'definition', 'dialogue_examples', 'greetings', 'voice_notes',
                    ]),
                    'world_id' => $copy->id,
                ]);
            }

            foreach ($source->locations()->orderBy('sort_order')->get() as $location) {
                Location::create([
                    ...$location->only([
                        'name', 'slug', 'description', 'image_url', 'entry_condition',
                        'sort_order', 'is_start', 'meta',
                    ]),
                    'world_id' => $copy->id,
                ]);
            }

            foreach ($source->loreEntries()->get() as $entry) {
                WorldLoreEntry::create([
                    ...$entry->only([
                        'title', 'content', 'keywords', 'enabled', 'always_on',
                        'probability', 'sort_order', 'priority', 'group_label',
                    ]),
                    'world_id' => $copy->id,
                ]);
            }

            return $copy->load(['personas', 'locations']);
        });
    }
}
