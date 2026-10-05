<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

final class MessageCompleted implements ShouldBroadcast
{
    use Dispatchable;

    /** @param array<string, mixed> $message */
    public function __construct(
        public readonly int $chatId,
        public readonly array $message,
        public readonly bool $partial = false,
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

    public function broadcastQueue(): string
    {
        return 'broadcasts';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return ['message' => $this->message, 'partial' => $this->partial];
    }
}
