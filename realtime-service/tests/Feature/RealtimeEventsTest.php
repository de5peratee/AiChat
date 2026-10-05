<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ChatSummarized;
use App\Events\LocationChanged;
use App\Events\MessageChunk;
use App\Events\MessageCompleted;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\TestCase;

/** Формат событий 1-в-1 совпадает с infra/EVENTS.md и мастер-промтом §3.7. */
final class RealtimeEventsTest extends TestCase
{
    public function test_message_chunk_format(): void
    {
        $event = new MessageChunk(11, '550e8400-aaa', 'Туман ');

        $this->assertSame('message.chunk', $event->broadcastAs());
        $channels = $event->broadcastOn();
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame('private-chat.11', $channels[0]->name);
        $this->assertSame(
            ['client_message_id' => '550e8400-aaa', 'delta' => 'Туман '],
            $event->broadcastWith()
        );
    }

    public function test_message_completed_format(): void
    {
        $message = ['id' => 101, 'chat_id' => 11, 'role' => 'assistant', 'content' => 'Hi', 'status' => 'done'];
        $event = new MessageCompleted(11, $message);

        $this->assertSame('message.completed', $event->broadcastAs());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame(['message' => $message], $event->broadcastWith());
    }

    public function test_location_changed_format(): void
    {
        $event = new LocationChanged(11, 21, 22, ['id' => 22, 'name' => 'Темный лес'], 'герой вышел из таверны');

        $this->assertSame('location.changed', $event->broadcastAs());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame([
            'chat_id' => 11,
            'from' => ['id' => 21],
            'to' => ['id' => 22],
            'location' => ['id' => 22, 'name' => 'Темный лес'],
            'reason' => 'герой вышел из таверны',
        ], $event->broadcastWith());
    }

    public function test_chat_summarized_format(): void
    {
        $event = new ChatSummarized(11, 'Хроника...');

        $this->assertSame('chat.summarized', $event->broadcastAs());
        $this->assertSame('private-chat.11', $event->broadcastOn()[0]->name);
        $this->assertSame(['chat_id' => 11, 'summary' => 'Хроника...'], $event->broadcastWith());
    }
}
