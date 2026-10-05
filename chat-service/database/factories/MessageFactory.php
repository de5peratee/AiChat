<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Message> */
final class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'role' => 'user',
            'content' => fake()->sentence(8),
            'tokens_in' => 0,
            'tokens_out' => 0,
            'model_used' => null,
            'client_message_id' => (string) Str::uuid(),
            'status' => 'done',
            'parent_id' => null,
            'variant_index' => 0,
            'rating' => null,
        ];
    }

    public function assistant(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => 'assistant']);
    }
}
