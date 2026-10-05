<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\World;

/** Сборка system_prompt из полей мира (TICKET-005). MVP: всегда пересобирать при PATCH. */
final class WorldService
{
    public static function buildSystemPrompt(World $world): string
    {
        $parts = [
            'Мир «'.$world->title.'» (жанр: '.$world->genre.', тон: '.($world->tone ?: 'epic').').',
        ];
        if ($world->tagline !== null && $world->tagline !== '') {
            $parts[] = $world->tagline;
        }
        $parts[] = 'Описание мира: '.$world->description;
        if ($world->rules !== null && $world->rules !== '') {
            $parts[] = 'Правила мира: '.$world->rules;
        }
        $parts[] = 'Ты ведёшь историю от 2-го лица, описываешь мир и его обитателей ярко и последовательно.';

        return implode("\n\n", $parts);
    }

    /** @param array<string, mixed> $data */
    public function create(int $ownerId, array $data): World
    {
        $world = new World($data);
        $world->owner_id = $ownerId;
        $world->system_prompt = self::buildSystemPrompt($world);
        $world->save();

        return $world;
    }

    /** @param array<string, mixed> $data */
    public function update(World $world, array $data): World
    {
        $world->fill($data);
        $world->system_prompt = self::buildSystemPrompt($world);
        $world->save();

        return $world;
    }
}
