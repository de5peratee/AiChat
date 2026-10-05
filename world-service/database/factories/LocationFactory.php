<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Location> */
final class LocationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement(['Таверна «Якорь»', 'Тёмный лес', 'Рыночная площадь', 'Старый маяк', 'Заброшенное аббатство']);

        return [
            'name' => $name,
            'slug' => str()->slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->paragraph(2),
            'image_url' => null,
            'entry_condition' => 'Показывать, если герой рядом.',
            'sort_order' => fake()->numberBetween(1, 10),
            'is_start' => false,
            'meta' => ['ambient_sound' => 'дождь'],
        ];
    }
}
