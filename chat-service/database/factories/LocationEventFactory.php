<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LocationEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LocationEvent> */
final class LocationEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'from_location_id' => 1,
            'to_location_id' => 2,
            'trigger' => 'ai',
            'confidence' => 0.9,
            'reason' => 'герой вышел из таверны',
            'message_id' => null,
        ];
    }
}
