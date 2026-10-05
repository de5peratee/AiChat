<?php

declare(strict_types=1);

namespace App\Llm;

use Generator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;

/**
 * Клиент ai-orchestrator (internal HTTP): стрим, once, классификация, саммари, rename.
 * Провайдеры/ретраи/ai_requests живут в ai-orchestrator — chat-service их не знает.
 */
final class LlmClient
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $meta
     * @return Generator<int, string>
     */
    public function stream(array $messages, array $options = [], array $meta = []): Generator
    {
        $response = $this->request()
            ->withOptions(['stream' => true])
            ->timeout(0)
            ->post($this->url('/api/v1/internal/llm/stream'), [
                'messages' => $messages,
                ...$options,
                ...$meta,
            ]);

        if ($response->failed()) {
            throw new LlmClientException('ai_http_'.$response->status());
        }

        yield from $this->readStream($response->toPsrResponse()->getBody());
    }

    /** @param array<int, array{role: string, content: string}> $messages
     *  @param array<string, mixed> $options
     *  @param array<string, mixed> $meta */
    public function once(array $messages, array $options = [], array $meta = []): string
    {
        $response = $this->request()->timeout((int) config('services.ai_timeout', 60))
            ->post($this->url('/api/v1/internal/llm/once'), ['messages' => $messages, ...$options, ...$meta]);

        $this->ensureOk($response);

        return (string) $response->json('data.content', '');
    }

    /**
     * @param  array<int, array{id: int, name: string, description: string|null}>  $locations
     * @param  array<int, string>  $recentMessages
     * @return array{location_id: int|null, confidence: float, reason: string|null}
     */
    public function classifyLocation(array $locations, ?int $currentLocationId, array $recentMessages, array $meta = []): array
    {
        $response = $this->request()->timeout(30)->post($this->url('/api/v1/internal/llm/classify-location'), [
            'locations' => $locations,
            'current_location_id' => $currentLocationId,
            'recent_messages' => array_values($recentMessages),
            ...$meta,
        ]);

        $this->ensureOk($response);

        return [
            'location_id' => $response->json('data.location_id'),
            'confidence' => (float) $response->json('data.confidence', 0.0),
            'reason' => $response->json('data.reason'),
        ];
    }

    /** @param array<int, string> $transcript */
    public function summarize(array $transcript, array $meta = []): string
    {
        $response = $this->request()->timeout(60)->post($this->url('/api/v1/internal/llm/summarize'), [
            'transcript' => array_values($transcript),
            ...$meta,
        ]);

        $this->ensureOk($response);

        return (string) $response->json('data.summary', '');
    }

    /** @param array<int, string> $transcript */
    public function rename(array $transcript, ?string $fallback = null, array $meta = []): string
    {
        $response = $this->request()->timeout(30)->post($this->url('/api/v1/internal/llm/rename'), [
            'transcript' => array_values($transcript),
            'fallback' => $fallback,
            ...$meta,
        ]);

        $this->ensureOk($response);

        return (string) $response->json('data.title', $fallback ?? 'Новый чат');
    }

    /** @return Generator<int, string> */
    private function readStream(StreamInterface $body): Generator
    {
        $buffer = '';
        $errorPending = false;
        while (! $body->eof()) {
            $buffer .= $body->read(4096);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);

                if ($line === '') {
                    continue;
                }
                if ($line === 'event: error') {
                    $errorPending = true;

                    continue;
                }
                if (! str_starts_with($line, 'data:')) {
                    continue;
                }
                $data = trim(substr($line, 5));
                if ($data === '[DONE]') {
                    return;
                }
                $json = json_decode($data, true);
                if (! is_array($json)) {
                    continue;
                }
                if ($errorPending) {
                    throw new LlmClientException((string) ($json['message'] ?? $json['code'] ?? 'llm_error'));
                }
                if (isset($json['delta']) && is_string($json['delta'])) {
                    yield $json['delta'];
                }
            }
        }
    }

    private function ensureOk(Response $response): void
    {
        if ($response->failed()) {
            throw new LlmClientException('ai_http_'.$response->status());
        }
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
            ->acceptJson();
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.ai_url'), '/').$path;
    }
}
