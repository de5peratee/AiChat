<?php

declare(strict_types=1);

namespace App\Streaming;

use Illuminate\Support\Facades\Redis;

/** Prod-реализация: Redis List, FIFO через RPUSH+BLPOP, TTL 10 минут. */
final class RedisStreamChannel implements StreamChannel
{
    private const TTL_SECONDS = 600;

    public function push(string $clientMessageId, string $payload): void
    {
        $key = $this->key($clientMessageId);
        // PhpRedis: значение передаётся скаляром (массив был бы строкой "Array")
        Redis::rpush($key, $payload);
        Redis::expire($key, self::TTL_SECONDS);
    }

    public function pop(string $clientMessageId, int $timeoutSeconds): ?string
    {
        /** @var array{0: string, 1: string}|null $result */
        $result = Redis::blpop([$this->key($clientMessageId)], $timeoutSeconds);

        return $result[1] ?? null;
    }

    public function forget(string $clientMessageId): void
    {
        Redis::del($this->key($clientMessageId));
    }

    private function key(string $clientMessageId): string
    {
        return 'stream:'.$clientMessageId;
    }
}
