<?php

declare(strict_types=1);

namespace App\Llm;

use InvalidArgumentException;

/** Выбор провайдера по env AI_PROVIDER (TICKET-014). */
final class LlmProviderFactory
{
    public function create(?string $provider = null): LlmProvider
    {
        return match ($provider ?? (string) config('ai.provider')) {
            'openai' => new OpenAiProvider((string) config('ai.api_key'), (string) config('ai.base_url')),
            'ollama' => new OllamaProvider((string) config('ai.ollama_url')),
            'anthropic' => new AnthropicProvider((string) config('ai.api_key')),
            'fake' => new FakeProvider,
            default => throw new InvalidArgumentException('Unknown AI provider: '.$provider),
        };
    }
}
