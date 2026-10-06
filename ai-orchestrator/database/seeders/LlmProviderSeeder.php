<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LlmProvider;
use Illuminate\Database\Seeder;

/**
 * Базовый реестр провайдеров (TICKET-025). Идемпотентно: реальные провайдеры создаются
 * выключенными и без ключей — включаются в бекофисе; fake включён для локальной разработки.
 */
final class LlmProviderSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            [
                'slug' => 'fake',
                'name' => 'Fake (dev/test)',
                'driver' => 'fake',
                'models' => ['fake-model'],
                'default_model' => 'fake-model',
                'is_enabled' => true,
                'is_default' => true,
            ],
            [
                'slug' => 'openai',
                'name' => 'OpenAI',
                'driver' => 'openai',
                'base_url' => null,
                'models' => ['gpt-4o-mini', 'gpt-4o'],
                'default_model' => 'gpt-4o-mini',
                'is_enabled' => false,
                'is_default' => false,
            ],
            [
                'slug' => 'openrouter',
                'name' => 'OpenRouter',
                'driver' => 'openai_compatible',
                'base_url' => 'https://openrouter.ai/api/v1',
                // Пресеты для ролевого/NSFW чата, cheap-first (TICKET-105). Цены за 1M in/out:
                // Cydonia $0.30/$0.50 · Venice Uncensored $0.20/$0.90 (есть :free, 32K) ·
                // UnslopNemo $0.40/$0.40 (1M ctx) · Euryale 70B $0.65/$0.75.
                'models' => [
                    'thedrummer/cydonia-24b-v4.1',
                    'cognitivecomputations/dolphin-mistral-24b-venice-edition',
                    'thedrummer/unslopnemo-12b',
                    'sao10k/l3.3-euryale-70b',
                ],
                'default_model' => 'thedrummer/cydonia-24b-v4.1',
                'is_enabled' => false,
                'is_default' => false,
            ],
            [
                'slug' => 'opencode',
                'name' => 'OpenCode Zen',
                'driver' => 'openai_compatible',
                'base_url' => 'https://opencode.ai/zen/v1',
                'models' => [
                    'deepseek-v4-flash',
                    'glm-5',
                    'kimi-k2.5',
                    'mimo-v2.5-free',
                ],
                'default_model' => 'deepseek-v4-flash',
                'is_enabled' => false,
                'is_default' => false,
            ],
        ];

        foreach ($providers as $provider) {
            $existing = LlmProvider::query()->where('slug', $provider['slug'])->first();

            if ($existing !== null) {
                // Флаги включения/дефолта — зона админа: повторный seed их не сбрасывает
                $existing->update([
                    'name' => $provider['name'],
                    'base_url' => $provider['base_url'] ?? null,
                    'models' => $provider['models'],
                    'default_model' => $provider['default_model'] ?? null,
                ]);

                continue;
            }

            LlmProvider::query()->create($provider);
        }
    }
}
