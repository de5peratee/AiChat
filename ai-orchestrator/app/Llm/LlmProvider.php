<?php

declare(strict_types=1);

namespace App\Llm;

use Generator;

/**
 * Провайдер LLM (TICKET-014). Новый провайдер = новый класс + строка в фабрике,
 * job'ы и сервисы не меняются (см. tickets/ai-engineer/README.md).
 */
interface LlmProvider
{
    public function name(): string;

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options  model/temperature/top_p/max_tokens/json/purpose
     * @return Generator<int, string> дельты текста по мере генерации
     */
    public function chatStream(array $messages, array $options = []): Generator;

    /** @param array<int, array{role: string, content: string}> $messages
     *  @param array<string, mixed> $options */
    public function chatOnce(array $messages, array $options = []): string;
}
