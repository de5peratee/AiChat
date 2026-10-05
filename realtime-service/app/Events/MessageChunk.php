<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** SSE/WebSocket-дубль чанка стриминга (см. infra/EVENTS.md v1). */
final class MessageChunk implements ShouldBroadcast
{
    use Dispatchable;

    public function __construct(
        public readonly int $chatId,
        public readonly string $clientMessageId,
        public readonly string $delta,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->chatId)];
    }

    public function broadcastAs(): string
    {
        return 'message.chunk';
    }

    /** @return array<string, string> */
    public function broadcastWith(): array
    {
        return [
            'client_message_id' => $this->clientMessageId,
            'delta' => $this->delta,
        ];
    }
}
