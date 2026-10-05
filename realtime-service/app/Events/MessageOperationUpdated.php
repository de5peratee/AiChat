<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** Зеркало контракта v2 (источник — chat-service, TICKET-028). */
final class MessageOperationUpdated implements ShouldBroadcast
{
    use Dispatchable;

    /** @param array<string, mixed> $operation */
    public function __construct(
        public readonly int $chatId,
        public readonly array $operation,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->chatId)];
    }

    public function broadcastAs(): string
    {
        return 'message.operation.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->operation;
    }
}
