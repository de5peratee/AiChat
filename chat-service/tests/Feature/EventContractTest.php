<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ChatSummarized;
use App\Events\LocationChanged;
use App\Events\MessageChunk;
use App\Events\MessageCompleted;
use Tests\TestCase;

/** Snapshot-тест контракта WS-событий: формат 1-в-1 с infra/EVENTS.md (TICKET-018). */
final class EventContractTest extends TestCase
{
    public function test_message_chunk_contract(): void
    {
        $event = new MessageChunk(11, '550e8400-aaa', 'Туман ');

        $this->assertSame('message.chunk', $event->broadcastAs());
        $this->assertSame('broadcasts', $event->broadcastQueue());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame(['client_message_id' => '550e8400-aaa', 'delta' => 'Туман '], $event->broadcastWith());
    }

    public function test_message_completed_contract(): void
    {
        $message = ['id' => 101, 'chat_id' => 11, 'role' => 'assistant', 'content' => 'Hi', 'status' => 'done'];
        $event = new MessageCompleted(11, $message, partial: false);

        $this->assertSame('message.completed', $event->broadcastAs());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame(['message' => $message, 'partial' => false], $event->broadcastWith());
    }

    public function test_location_changed_contract_broadcasts_to_chat_and_world(): void
    {
        $event = new LocationChanged(11, 5, 21, 22, ['id' => 22, 'name' => 'Тёмный лес', 'description' => 'Туман'], 'герой вышел из таверны', 0.92);

        $channels = array_map(static fn ($c): string => $c->name, $event->broadcastOn());
        $this->assertSame(['private-chat.11', 'private-world.5'], $channels);
        $this->assertSame('location.changed', $event->broadcastAs());
        $this->assertSame([
            'chat_id' => 11,
            'world_id' => 5,
            'from' => ['id' => 21],
            'to' => ['id' => 22],
            'location' => ['id' => 22, 'name' => 'Тёмный лес', 'description' => 'Туман'],
            'reason' => 'герой вышел из таверны',
            'confidence' => 0.92,
        ], $event->broadcastWith());
    }

    public function test_chat_summarized_contract(): void
    {
        $event = new ChatSummarized(11, 'Хроника...');

        $this->assertSame('chat.summarized', $event->broadcastAs());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame(['chat_id' => 11, 'summary' => 'Хроника...'], $event->broadcastWith());
    }
}
