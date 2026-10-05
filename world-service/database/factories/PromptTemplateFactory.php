<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PromptTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PromptTemplate> */
final class PromptTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => 2,
            'name' => 'Свой пресет '.fake()->unique()->word(),
            'system_prompt_body' => "Ты ведёшь историю.\nМир: {{world_lore}}\nПерсона: {{persona}}\nСцена: {{location}}",
            'temperature' => 0.8,
            'top_p' => 1.0,
            'max_tokens' => 1024,
            'model' => 'gpt-4o-mini',
            'few_shot_examples' => null,
            'is_system' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_id' => null,
            'is_system' => true,
        ]);
    }
}
