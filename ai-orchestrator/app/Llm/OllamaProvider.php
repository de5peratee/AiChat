<?php

declare(strict_types=1);

namespace App\Llm;

/** Ollama — OpenAI-совместимый локальный backend (https://github.com/ollama/ollama/blob/main/docs/openai.md). */
final class OllamaProvider extends OpenAiProvider
{
    public function __construct(string $baseUrl)
    {
        parent::__construct('ollama', $baseUrl);
    }

    public function name(): string
    {
        return 'ollama';
    }
}
