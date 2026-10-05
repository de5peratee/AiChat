<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\LocationChanged;
use App\Jobs\DetectLocation;
use App\Models\Chat;
use App\Models\LocationEvent;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class DetectLocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    /** @param array{location_id: int|null, confidence: float, reason: string} $classification */
    private function fakeSources(array $classification = ['location_id' => 2, 'confidence' => 0.92, 'reason' => 'герой вышел в лес']): void
    {
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => [
                ['id' => 1, 'name' => 'Таверна', 'description' => 'Тёплый свет', 'is_start' => true],
                ['id' => 2, 'name' => 'Тёмный лес', 'description' => 'Туман', 'is_start' => false],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => ['entries' => [], 'tokens' => 0]]),
            'http://ai-orchestrator:8000/api/v1/internal/llm/classify-location' => Http::response(['data' => $classification]),
        ]);
    }

    private function chat(int $currentLocation = 1): Chat
    {
        return Chat::factory()->create([
            'user_id' => 2,
            'world_id' => 5,
            'current_location_id' => $currentLocation,
        ]);
    }

    public function test_confident_move_updates_chat_event_and_broadcasts(): void
    {
        $this->fakeSources();
        Event::fake([LocationChanged::class]);
        $chat = $this->chat();
        $message = Message::factory()->for($chat)->create(['content' => 'Я выхожу из таверны в тёмный лес']);

        DetectLocation::dispatchSync($chat->id, $message->id);

        $this->assertSame(2, (int) $chat->fresh()->current_location_id);
        $this->assertDatabaseHas('location_events', [
            'chat_id' => $chat->id,
            'from_location_id' => 1,
            'to_location_id' => 2,
            'trigger' => 'ai',
        ]);
        Event::assertDispatched(LocationChanged::class, function (LocationChanged $event) use ($chat): bool {
            $channels = array_map(static fn ($c): string => $c->name, $event->broadcastOn());

            return $event->chatId === $chat->id
                && $event->worldId === 5
                && $event->fromId === 1
                && $event->toId === 2
                && $event->location['name'] === 'Тёмный лес'
                && in_array('private-chat.'.$chat->id, $channels, true)
                && in_array('private-world.5', $channels, true);
        });
    }

    public function test_low_confidence_logs_event_without_move(): void
    {
        $this->fakeSources(['location_id' => 2, 'confidence' => 0.30, 'reason' => 'может быть, лес']);
        Event::fake([LocationChanged::class]);
        $chat = $this->chat();
        $message = Message::factory()->for($chat)->create(['content' => 'Хм…']);

        DetectLocation::dispatchSync($chat->id, $message->id);

        $this->assertSame(1, (int) $chat->fresh()->current_location_id);
        $event = LocationEvent::firstOrFail();
        $this->assertNull($event->to_location_id);
        $this->assertStringStartsWith('low_confidence:', (string) $event->reason);
        Event::assertNotDispatched(LocationChanged::class);
    }

    public function test_unknown_location_id_is_guarded(): void
    {
        $this->fakeSources(['location_id' => 999, 'confidence' => 0.99, 'reason' => 'выдумал']);
        $chat = $this->chat();
        $message = Message::factory()->for($chat)->create(['content' => 'Иду куда-то']);

        DetectLocation::dispatchSync($chat->id, $message->id);

        $this->assertSame(1, (int) $chat->fresh()->current_location_id);
        $this->assertDatabaseCount('location_events', 1);
        $this->assertNull(LocationEvent::firstOrFail()->to_location_id);
    }

    public function test_same_location_does_not_emit_event(): void
    {
        $this->fakeSources(['location_id' => 1, 'confidence' => 0.95, 'reason' => 'всё ещё в таверне']);
        $chat = $this->chat();
        $message = Message::factory()->for($chat)->create(['content' => 'Осматриваюсь']);

        DetectLocation::dispatchSync($chat->id, $message->id);

        $this->assertDatabaseCount('location_events', 0);
    }

    public function test_manual_move_sets_manual_trigger_and_validates_world(): void
    {
        $this->fakeSources();
        Event::fake([LocationChanged::class]);
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/move", ['location_id' => 2])
            ->assertStatus(202)
            ->assertJsonPath('data.moved', true);

        $this->assertSame(2, (int) $chat->fresh()->current_location_id);
        $this->assertDatabaseHas('location_events', ['chat_id' => $chat->id, 'trigger' => 'manual', 'to_location_id' => 2]);

        // Локация не из мира чата → 422
        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/move", ['location_id' => 99])
            ->assertUnprocessable();

        // Чужой чат → 404
        $this->withHeaders(['X-User-Id' => '9'])
            ->postJson("/api/v1/chats/{$chat->id}/move", ['location_id' => 2])
            ->assertNotFound();
    }

    public function test_location_history_returns_timeline(): void
    {
        $this->fakeSources();
        $chat = $this->chat();
        LocationEvent::factory()->for($chat)->create(['trigger' => 'manual', 'reason' => 'ручной переход']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}/location-history")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.trigger', 'manual');
    }
}
