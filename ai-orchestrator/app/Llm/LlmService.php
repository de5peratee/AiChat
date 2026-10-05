<?php

declare(strict_types=1);

namespace App\Llm;

use App\Models\AiRequest;
use Generator;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Обёртка над провайдером: ретраи с backoff, фолбэк-модель, circuit-breaker,
 * лог каждого вызова в ai_requests (TICKET-014).
 */
final class LlmService
{
    private const CIRCUIT_KEY = 'llm:circuit_open';

    private const FAILURES_KEY = 'llm:failures';

    public function __construct(
        private LlmProvider $provider,
        private readonly LlmProviderFactory $factory,
    ) {}

    /**
     * Выбор провайдера на конкретный вызов (TICKET-027): неизвестный/выключенный
     * slug молча заменяется дефолтным — чат пользователя не ломается.
     */
    public function withProvider(?string $slug): static
    {
        if ($slug !== null && $slug !== '') {
            $this->provider = $this->factory->createOrDefault($slug);
        }

        return $this;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $meta  chat_id/message_id/purpose
     * @return Generator<int, string>
     */
    public function chatStream(array $messages, array $options = [], array $meta = []): Generator
    {
        $model = (string) ($options['model'] ?? config('ai.default_model'));
        $attempt = 0;
        $tokensIn = $this->tokensIn($messages);
        $start = microtime(true);
        $outLength = 0;

        while (true) {
            try {
                $this->guardCircuit();
                foreach ($this->provider->chatStream($messages, [...$options, 'model' => $model]) as $chunk) {
                    $outLength += mb_strlen($chunk);
                    yield $chunk;
                }
                $this->recordSuccess();
                $this->log($meta, $model, 'ok', $tokensIn, $this->tokensFromLength($outLength), $start);

                return;
            } catch (LlmCircuitOpenException $e) {
                $this->log($meta, $model, 'error', $tokensIn, 0, $start, $e->getMessage());

                throw $e;
            } catch (Throwable $e) {
                $attempt++;
                $this->recordFailure();
                if ($attempt >= (int) config('ai.retries')) {
                    $fallback = (string) config('ai.fallback_model');
                    if ($fallback !== '' && $fallback !== $model) {
                        try {
                            $fallbackStart = microtime(true);
                            foreach ($this->provider->chatStream($messages, [...$options, 'model' => $fallback]) as $chunk) {
                                $outLength += mb_strlen($chunk);
                                yield $chunk;
                            }
                            $this->recordSuccess();
                            $this->log($meta, $fallback, 'fallback', $tokensIn, $this->tokensFromLength($outLength), $fallbackStart);

                            return;
                        } catch (Throwable $fallbackError) {
                            $this->log($meta, $fallback, 'error', $tokensIn, 0, $fallbackStart, $fallbackError->getMessage());

                            throw $fallbackError;
                        }
                    }
                    $this->log($meta, $model, 'error', $tokensIn, 0, $start, $e->getMessage());

                    throw $e;
                }
                $this->sleepBackoff($attempt);
            }
        }
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $meta
     */
    public function chatOnce(array $messages, array $options = [], array $meta = []): string
    {
        $model = (string) ($options['model'] ?? config('ai.default_model'));
        $attempt = 0;
        $tokensIn = $this->tokensIn($messages);
        $start = microtime(true);

        while (true) {
            try {
                $this->guardCircuit();
                $content = $this->provider->chatOnce($messages, [...$options, 'model' => $model]);
                $this->recordSuccess();
                $this->log($meta, $model, 'ok', $tokensIn, $this->tokensFromLength(mb_strlen($content)), $start);

                return $content;
            } catch (LlmCircuitOpenException $e) {
                $this->log($meta, $model, 'error', $tokensIn, 0, $start, $e->getMessage());

                throw $e;
            } catch (Throwable $e) {
                $attempt++;
                $this->recordFailure();
                if ($attempt >= (int) config('ai.retries')) {
                    $fallback = (string) config('ai.fallback_model');
                    if ($fallback !== '' && $fallback !== $model) {
                        try {
                            $fallbackStart = microtime(true);
                            $content = $this->provider->chatOnce($messages, [...$options, 'model' => $fallback]);
                            $this->recordSuccess();
                            $this->log($meta, $fallback, 'fallback', $tokensIn, $this->tokensFromLength(mb_strlen($content)), $fallbackStart);

                            return $content;
                        } catch (Throwable $fallbackError) {
                            $this->log($meta, $fallback, 'error', $tokensIn, 0, $fallbackStart, $fallbackError->getMessage());

                            throw $fallbackError;
                        }
                    }
                    $this->log($meta, $model, 'error', $tokensIn, 0, $start, $e->getMessage());

                    throw $e;
                }
                $this->sleepBackoff($attempt);
            }
        }
    }

    public function providerName(): string
    {
        return $this->provider->name();
    }

    private function guardCircuit(): void
    {
        if (Cache::get(self::CIRCUIT_KEY)) {
            throw new LlmCircuitOpenException;
        }
    }

    private function recordSuccess(): void
    {
        Cache::forget(self::FAILURES_KEY);
        Cache::forget(self::CIRCUIT_KEY);
    }

    private function recordFailure(): void
    {
        $failures = (int) Cache::increment(self::FAILURES_KEY);
        if ($failures >= (int) config('ai.circuit_failures')) {
            Cache::put(self::CIRCUIT_KEY, true, (int) config('ai.circuit_ttl'));
        }
    }

    private function sleepBackoff(int $attempt): void
    {
        /** @var array<int, int> $backoff */
        $backoff = config('ai.backoff_ms');
        $ms = $backoff[$attempt - 1] ?? end($backoff);
        if ($ms > 0) {
            usleep((int) $ms * 1000);
        }
    }

    /** @param array<int, array{role: string, content: string}> $messages */
    private function tokensIn(array $messages): int
    {
        return $this->tokensFromLength(array_sum(array_map(fn (array $m): int => mb_strlen((string) $m['content']), $messages)));
    }

    private function tokensFromLength(int $length): int
    {
        // Заглушка до tiktoken-v2: ~4 символа на токен
        return (int) ceil($length / 4);
    }

    /** @param array<string, mixed> $meta */
    private function log(array $meta, string $model, string $status, int $tokensIn, int $tokensOut, float $start, ?string $error = null): void
    {
        AiRequest::create([
            'chat_id' => $meta['chat_id'] ?? null,
            'message_id' => $meta['message_id'] ?? null,
            'user_id' => $meta['user_id'] ?? null,
            'provider' => $this->provider->name(),
            'model' => $model,
            'purpose' => $meta['purpose'] ?? 'reply',
            'tokens_in' => $tokensIn,
            'tokens_out' => $tokensOut,
            'latency_ms' => (int) round((microtime(true) - $start) * 1000),
            'status' => $status,
            'error' => $error,
        ]);
    }
}
