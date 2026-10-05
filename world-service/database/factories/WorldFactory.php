<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\World;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<World> */
final class WorldFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => 2,
            'title' => fake()->sentence(3),
            'tagline' => fake()->sentence(6),
            'genre' => fake()->randomElement(World::GENRES),
            'tags' => ['cozy-mystery'],
            'description' => fake()->paragraph(3),
            'rules' => null,
            'tone' => 'epic',
            'system_prompt' => 'Сгенерируется сервисом.',
            'cover_image_url' => null,
            'visibility' => 'private',
            'nsfw' => false,
            'is_featured' => false,
            'chats_count' => 0,
        ];
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => ['visibility' => 'public']);
    }
}
