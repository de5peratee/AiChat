<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\UserPersona;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserPersona> */
final class UserPersonaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'details' => fake()->sentence(12),
            'is_default' => false,
        ];
    }
}
