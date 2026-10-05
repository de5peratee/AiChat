<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** Киллер-фича: мир реагирует на слова — фронт анимированно меняет правую панель. */
final class LocationChanged implements ShouldBroadcast
{
    use Dispatchable;

    /** @param array{id: int, name: string}|null $location */
    public function __construct(
        public readonly int $chatId,
        public readonly ?int $fromId,
        public readonly ?int $toId,
        public readonly ?array $location,
        public readonly ?string $reason,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.'.$this->chatId)];
    }

    public function broadcastAs(): string
    {
        return 'location.changed';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
            'from' => $this->fromId === null ? null : ['id' => $this->fromId],
            'to' => $this->toId === null ? null : ['id' => $this->toId],
            'location' => $this->location,
            'reason' => $this->reason,
        ];
    }
}
