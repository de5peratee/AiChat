<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Киллер-фича: событие уходит и участникам чата (private-chat.{id}),
 * и наблюдателям мира (private-world.{worldId}) — TICKET-018.
 */
final class LocationChanged implements ShouldBroadcast
{
    use Dispatchable;

    /** @param array{id: int, name: string, description: string|null}|null $location */
    public function __construct(
        public readonly int $chatId,
        public readonly int $worldId,
        public readonly ?int $fromId,
        public readonly ?int $toId,
        public readonly ?array $location,
        public readonly ?string $reason,
        public readonly ?float $confidence = null,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.'.$this->chatId),
            new PrivateChannel('world.'.$this->worldId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'location.changed';
    }

    public function broadcastQueue(): string
    {
        return 'broadcasts';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'world_id' => $this->worldId,
            'from' => $this->fromId === null ? null : ['id' => $this->fromId],
            'to' => $this->toId === null ? null : ['id' => $this->toId],
            'location' => $this->location,
            'reason' => $this->reason,
            'confidence' => $this->confidence,
        ];
    }
}
