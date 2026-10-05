<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

final class MessageCompleted implements ShouldBroadcast
{
    use Dispatchable;

    /** @param array{id: int, chat_id: int, role: string, content: string, status: string} $message */
    public function __construct(
        public readonly int $chatId,
        public readonly array $message,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->chatId)];
    }

    public function broadcastAs(): string
    {
        return 'message.completed';
    }

    /** @return array<string, array> */
    public function broadcastWith(): array
    {
        return ['message' => $this->message];
    }
}
