<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Persona> */
final class PersonaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName().' '.$this->faker->randomElement(['Странник', 'Тень', 'Хранитель']),
            'tagline' => fake()->sentence(4),
            'tags' => ['mysterious-stranger'],
            'avatar_url' => null,
            'description' => 'Питч от первого лица: я встречаю тебя у таверны, дальше — твой ход…',
            'personality' => 'Говорит тихо, действует решительно, помнит обещания.',
            'speaking_style' => 'Короткие фразы, паузы.',
            'backstory' => 'Потерял караван в тёмном лесу.',
            'relationships' => 'Доверяет {{user}}, если тот держит слово.',
            'behavioral_rules' => 'Никогда не говорит за {{user}}.',
            'definition' => 'Соберётся сервисом.',
            'dialogue_examples' => [
                ['role' => 'user', 'content' => 'Кто ты?'],
                ['role' => 'assistant', 'content' => 'Тот, кто ждал тебя у огня.'],
            ],
            'greetings' => ['Туман над таверной. Я поднимаю взгляд: «Ты пришёл, {{user}}?»'],
            'voice_notes' => null,
        ];
    }
}
