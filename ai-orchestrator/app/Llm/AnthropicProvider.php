<?php

declare(strict_types=1);

namespace App\Llm;

use RuntimeException;

/**
 * Anthropic (Messages API) — заглушка: интерфейс зафиксирован, реализация в v2.
 * TODO v2: POST https://api.anthropic.com/v1/messages + SSE event: content_block_delta.
 */
final class AnthropicProvider implements LlmProvider
{
    public function __construct(private readonly string $apiKey) {}

    public function name(): string
    {
        return 'anthropic';
    }

    public function chatStream(array $messages, array $options = []): \Generator
    {
        throw new RuntimeException('AnthropicProvider не реализован в MVP (v2).');
    }

    public function chatOnce(array $messages, array $options = []): string
    {
        throw new RuntimeException('AnthropicProvider не реализован в MVP (v2).');
    }
}
