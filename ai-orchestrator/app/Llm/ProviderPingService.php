<?php

declare(strict_types=1);

namespace App\Llm;

use App\Models\LlmProvider as LlmProviderRecord;
use Illuminate\Support\Str;
use Throwable;

/**
 * Проверка связи с провайдером (TICKET-025): минимальный запрос с коротким таймаутом.
 * Секреты в ответ не попадают — только статус, латентность, модель и безопасный текст ошибки.
 */
final class ProviderPingService
{
    public function __construct(private readonly LlmProviderFactory $factory) {}

    /** @return array{ok: bool, latency_ms: int, model: string, error: ?string} */
    public function ping(LlmProviderRecord $record): array
    {
        $model = $record->default_model ?: ($record->models[0] ?? (string) config('ai.default_model'));
        $startedAt = microtime(true);

        try {
            $this->factory->createFromRecord($record)->chatOnce(
                [['role' => 'user', 'content' => 'ping']],
                ['model' => $model, 'max_tokens' => 4, 'temperature' => 0.0, 'timeout' => 10],
            );

            return [
                'ok' => true,
                'latency_ms' => $this->elapsed($startedAt),
                'model' => $model,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'latency_ms' => $this->elapsed($startedAt),
                'model' => $model,
                'error' => Str::limit($e->getMessage(), 200),
            ];
        }
    }

    private function elapsed(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }
}
