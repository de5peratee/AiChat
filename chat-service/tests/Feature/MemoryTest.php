<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\ChatSummarized;
use App\Jobs\SummarizeChat;
use App\Models\Chat;
use App\Models\ChatMemoryPin;
use App\Models\Message;
use App\Services\ChatContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MemoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_summarize_job_writes_summary_broadcasts_and_adds_ai_pins(): void
    {
        Event::fake([ChatSummarized::class]);
        Http::fake([
            'http://ai-orchestrator:8000/api/v1/internal/llm/summarize' => Http::response(['data' => [
                'summary' => 'Герой вышел из таверны. Он ищет древний сервер. Дверь в подвал заперта.',
            ]]),
        ]);
        $chat = Chat::factory()->create(['user_id' => 2]);
        for ($i = 0; $i < 20; $i++) {
            Message::factory()->for($chat)->create(['content' => "сообщение {$i}"]);
        }

        SummarizeChat::dispatchSync($chat->id);

        $chat->refresh();
        $this->assertNotEmpty($chat->summary);
        $this->assertSame((int) Message::max('id'), (int) $chat->summary_upto_message_id);
        Event::assertDispatched(ChatSummarized::class);
        $this->assertSame(3, $chat->pins()->where('is_ai', true)->count());
    }

    public function test_summarize_job_skips_when_not_enough_messages(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        Message::factory()->for($chat)->count(3)->create();

        SummarizeChat::dispatchSync($chat->id);

        $this->assertNull($chat->fresh()->summary);
    }

    public function test_summary_can_be_edited_manually_without_touching_upto(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2, 'summary' => 'старое', 'summary_upto_message_id' => 5]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}/summary", ['summary' => 'ручная хроника'])
            ->assertOk();

        $chat->refresh();
        $this->assertSame('ручная хроника', $chat->summary);
        $this->assertSame(5, (int) $chat->summary_upto_message_id);

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}/summary")
            ->assertOk()->assertJsonPath('data.summary', 'ручная хроника');

        $this->withHeaders(['X-User-Id' => '9'])
            ->getJson("/api/v1/chats/{$chat->id}/summary")
            ->assertNotFound();
    }

    public function test_pins_crud_limit_and_validation(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);

        $created = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/pins", ['content' => 'У героя есть факел.']);
        $created->assertCreated()->assertJsonPath('data.is_ai', false);
        $pinId = $created->json('data.id');

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}/pins")
            ->assertOk()->assertJsonCount(1, 'data');

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/pins", ['content' => str_repeat('x', 501)])
            ->assertUnprocessable();

        $this->withHeaders(['X-User-Id' => '9'])
            ->postJson("/api/v1/chats/{$chat->id}/pins", ['content' => 'чужое'])
            ->assertNotFound();

        $this->withHeaders(['X-User-Id' => '2'])
            ->deleteJson("/api/v1/chats/{$chat->id}/pins/{$pinId}")
            ->assertNoContent();
        $this->assertSame(0, $chat->pins()->count());
    }

    public function test_thirty_first_pin_returns_422(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        ChatMemoryPin::factory()->for($chat)->count(30)->create();

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/pins", ['content' => 'тридцать первый'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['content']]);
    }

    public function test_memory_embeddings_stub_uses_pgvector(): void
    {
        $type = DB::selectOne("
            SELECT udt_name FROM information_schema.columns
            WHERE table_name = 'memory_embeddings' AND column_name = 'embedding'
        ");

        $this->assertNotNull($type);
        $this->assertSame('vector', $type->udt_name);
    }

    public function test_pins_are_included_in_context_before_summary(): void
    {
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/personas/7' => Http::response(['data' => ['persona' => [
                'id' => 7, 'name' => 'Рейн', 'definition' => 'Ты — Рейн.', 'greetings' => ['Привет'],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => []]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => ['entries' => [], 'tokens' => 0]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса'], 'persona' => null,
            ]]),
        ]);
        $chat = Chat::factory()->create([
            'user_id' => 2, 'world_id' => 5, 'persona_id' => 7,
            'summary' => 'Старая хроника.',
        ]);
        ChatMemoryPin::factory()->for($chat)->create(['content' => 'У героя есть факел.']);

        $messages = app(ChatContextBuilder::class)->build($chat);
        $system = $messages[0]['content'];

        $pinsPos = strpos($system, 'У героя есть факел.');
        $summaryPos = strpos($system, 'Старая хроника.');
        $this->assertNotFalse($pinsPos);
        $this->assertNotFalse($summaryPos);
        $this->assertTrue($pinsPos < $summaryPos);
    }
}
