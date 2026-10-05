<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\WorldLoreEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorldLoreEntry> */
final class WorldLoreEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'История таверны',
            'content' => 'Таверна построена на месте старого телеграфа; в подвале гудит древний сервер.',
            'keywords' => ['таверна'],
            'enabled' => true,
            'always_on' => false,
            'probability' => 1.0,
            'sort_order' => 0,
            'priority' => 0,
            'group_label' => null,
        ];
    }
}
