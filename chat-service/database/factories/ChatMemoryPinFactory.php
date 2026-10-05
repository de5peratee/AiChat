<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ChatMemoryPin;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChatMemoryPin> */
final class ChatMemoryPinFactory extends Factory
{
    public function definition(): array
    {
        return [
            'content' => 'Факт: '.fake()->sentence(5),
            'created_by' => 2,
            'is_ai' => false,
        ];
    }

    public function ai(): static
    {
        return $this->state(fn (array $attributes): array => ['is_ai' => true, 'created_by' => 0]);
    }
}
