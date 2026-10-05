<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Петля качества для создателя (паттерн Chai, RESEARCH.md §11).
 * Читает готовый агрегат из Redis (10 мин), считает НЕ на лету.
 * Ключ `persona:feedback:{id}` заполняют chat-service (011, rating) / 023.
 * Формат: {likes, dislikes, rate_7d: [{day, likes, dislikes}], top_liked_excerpt}.
 */
final class PersonaFeedbackService
{
    /** @return array{likes: int, dislikes: int, rate_7d: array, top_liked_excerpt: string|null} */
    public static function get(int $personaId): array
    {
        /** @var array|null $cached */
        $cached = Cache::get('persona:feedback:'.$personaId);
        if (! is_array($cached)) {
            return ['likes' => 0, 'dislikes' => 0, 'rate_7d' => [], 'top_liked_excerpt' => null];
        }

        return [
            'likes' => (int) ($cached['likes'] ?? 0),
            'dislikes' => (int) ($cached['dislikes'] ?? 0),
            'rate_7d' => (array) ($cached['rate_7d'] ?? []),
            'top_liked_excerpt' => isset($cached['top_liked_excerpt']) ? (string) $cached['top_liked_excerpt'] : null,
        ];
    }

    /** @param array{likes?: int, dislikes?: int, rate_7d?: array, top_liked_excerpt?: string|null} $stats */
    public static function put(int $personaId, array $stats): void
    {
        Cache::put('persona:feedback:'.$personaId, $stats, 600);
    }
}
