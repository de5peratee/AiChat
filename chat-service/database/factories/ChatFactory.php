<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Chat;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Chat> */
final class ChatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => 2,
            'world_id' => 5,
            'persona_id' => null,
            'prompt_template_id' => null,
            'title' => 'Таверна у эльфа',
            'current_location_id' => null,
            'prompt_snapshot' => [
                'version' => 1,
                'rendered_system' => 'Ты ведёшь историю.',
                'source' => ['world_id' => 1],
                'params' => ['temperature' => 0.8, 'top_p' => 1.0, 'max_tokens' => 1024, 'model' => 'gpt-4o-mini'],
            ],
            'summary' => null,
            'summary_upto_message_id' => null,
            'settings' => null,
            'is_pinned' => false,
            'is_archived' => false,
            'last_message_at' => now(),
        ];
    }
}
