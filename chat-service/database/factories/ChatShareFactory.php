<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ChatShare;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ChatShare> */
final class ChatShareFactory extends Factory
{
    public function definition(): array
    {
        return [
            'share_token' => Str::random(32),
            'created_by' => 2,
            'expires_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => ['expires_at' => now()->subDay()]);
    }
}
