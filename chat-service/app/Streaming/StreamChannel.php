<?php

declare(strict_types=1);

namespace App\Streaming;

/**
 * Handoff чанков стрима между job'ом (015) и SSE-хендлером (012).
 * Prod: Redis List (job RPUSH-ит, хендлер BLPOP-ит); Tests: in-memory ArrayStreamChannel.
 */
interface StreamChannel
{
    /** Положить чанк (или служебный маркер '[DONE]' / '__ERROR__{json}') в канал. */
    public function push(string $clientMessageId, string $payload): void;

    /** Прочитать следующий чанк; null по таймауту (для heartbeat). */
    public function pop(string $clientMessageId, int $timeoutSeconds): ?string;

    public function forget(string $clientMessageId): void;
}
