<?php

declare(strict_types=1);

namespace App\Llm;

use Generator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;

/** OpenAI-совместимый провайдер (работает и с Ollama через AI_BASE_URL). */
class OpenAiProvider implements LlmProvider
{
    public function __construct(
        protected readonly string $apiKey,
        protected readonly string $baseUrl,
        /** Имя провайдера в логах: для реестра — slug записи (openrouter, opencode, …). */
        protected readonly string $providerName = 'openai',
    ) {}

    public function name(): string
    {
        return $this->providerName;
    }

    public function chatStream(array $messages, array $options = []): Generator
    {
        $response = $this->request($options, stream: true)
            ->withOptions(['stream' => true])
            ->post($this->url(), $this->payload($messages, $options, stream: true));

        $this->ensureOk($response);

        yield from $this->readStream($response->toPsrResponse()->getBody());
    }

    public function chatOnce(array $messages, array $options = []): string
    {
        $response = $this->request($options)->post($this->url(), $this->payload($messages, $options, stream: false));

        $this->ensureOk($response);

        return (string) $response->json('choices.0.message.content', '');
    }

    /** @param array<string, mixed> $options */
    private function request(array $options, bool $stream = false): PendingRequest
    {
        // Стрим — длинный idle-таймаут (по умолчанию 300с), обычный запрос — короткий.
        $timeout = (int) ($options['timeout'] ?? ($stream ? config('ai.stream_timeout') : config('ai.timeout')));

        return Http::withToken($this->apiKey)
            ->connectTimeout((int) config('ai.connect_timeout'))
            ->timeout($timeout)
            ->acceptJson();
    }

    private function url(): string
    {
        return rtrim($this->baseUrl, '/').'/chat/completions';
    }

    private function ensureOk(Response $response): void
    {
        if ($response->failed()) {
            throw new LlmException('llm_http_'.$response->status(), $response->status());
        }
    }

    /** @return Generator<int, string> */
    private function readStream(StreamInterface $body): Generator
    {
        $buffer = '';
        while (! $body->eof()) {
            $buffer .= $body->read(4096);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                yield from OpenAiSseParser::parseLine($line);
            }
        }
        if (trim($buffer) !== '') {
            yield from OpenAiSseParser::parseLine($buffer);
        }
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function payload(array $messages, array $options, bool $stream): array
    {
        $payload = [
            'model' => (string) ($options['model'] ?? config('ai.default_model')),
            'messages' => $messages,
            'temperature' => (float) ($options['temperature'] ?? 0.8),
            'top_p' => (float) ($options['top_p'] ?? 1.0),
            'max_tokens' => (int) ($options['max_tokens'] ?? 1024),
            'stream' => $stream,
        ];
        if (! empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        return $payload;
    }
}
