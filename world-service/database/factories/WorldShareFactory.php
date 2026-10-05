<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WorldShare;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<WorldShare> */
final class WorldShareFactory extends Factory
{
    public function definition(): array
    {
        return [
            'share_token' => Str::random(32),
            'permission' => 'view',
            'created_by' => 2,
            'expires_at' => null,
        ];
    }

    public function fork(): static
    {
        return $this->state(fn (array $attributes): array => ['permission' => 'fork']);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => ['expires_at' => now()->subDay()]);
    }
}
