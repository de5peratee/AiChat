<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CreditBalance;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Стартовый баланс демо-юзеров (TICKET-022/023): идемпотентно
        foreach ([1, 2] as $userId) {
            CreditBalance::firstOrCreate(
                ['user_id' => $userId],
                ['balance' => (int) config('ai.start_balance', 1000)],
            );
        }

        // Реестр LLM-провайдеров (TICKET-025)
        $this->call(LlmProviderSeeder::class);
    }
}
