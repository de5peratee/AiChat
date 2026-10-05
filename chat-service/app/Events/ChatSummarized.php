<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

final class ChatSummarized implements ShouldBroadcast
{
    use Dispatchable;

    public function __construct(
        public readonly int $chatId,
        public readonly string $summary,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->chatId)];
    }

    public function broadcastAs(): string
    {
        return 'chat.summarized';
    }

    public function broadcastQueue(): string
    {
        return 'broadcasts';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return ['chat_id' => $this->chatId, 'summary' => $this->summary];
    }
}
