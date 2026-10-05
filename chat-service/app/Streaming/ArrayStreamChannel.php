<?php

declare(strict_types=1);

namespace App\Streaming;

/**
 * Тестовая/локальная реализация без Redis: статическое хранилище в процессе.
 * pop с таймаутом крутится короткими итерациями и уважает stop-флаги хендлера.
 */
final class ArrayStreamChannel implements StreamChannel
{
    /** @var array<string, array<int, string>> */
    private static array $queues = [];

    public function push(string $clientMessageId, string $payload): void
    {
        self::$queues[$clientMessageId][] = $payload;
    }

    public function pop(string $clientMessageId, int $timeoutSeconds): ?string
    {
        $waitedMs = 0;
        while ($waitedMs < $timeoutSeconds * 1000) {
            if (! empty(self::$queues[$clientMessageId])) {
                return array_shift(self::$queues[$clientMessageId]);
            }
            usleep(10_000);
            $waitedMs += 10;
        }

        return null;
    }

    public function forget(string $clientMessageId): void
    {
        unset(self::$queues[$clientMessageId]);
    }

    public static function reset(): void
    {
        self::$queues = [];
    }

    /** @return array<int, string> */
    public static function pending(string $clientMessageId): array
    {
        return self::$queues[$clientMessageId] ?? [];
    }
}
