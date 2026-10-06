<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\MessageOperation;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** Статус асинхронной операции над сообщением (TICKET-028, контракт EVENTS v2). */
final class MessageOperationUpdated implements ShouldBroadcast
{
    use Dispatchable;

    public function __construct(public readonly MessageOperation $operation) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->operation->chat_id)];
    }

    public function broadcastAs(): string
    {
        return 'message.operation.updated';
    }

    public function broadcastQueue(): string
    {
        return 'broadcasts';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'operation_id' => $this->operation->operation_id,
            'chat_id' => $this->operation->chat_id,
            'message_id' => $this->operation->message_id,
            'type' => $this->operation->type,
            'status' => $this->operation->status,
            'error' => $this->operation->error,
        ];
    }
}
