<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\GenerateAiReply;
use App\Models\Chat;
use App\Models\ChatMemoryPin;
use App\Models\Message;
use App\Models\MessageOperation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ChatManageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    /** Полный сброс стабов (Http::fake дописывает, а не заменяет правила). */
    private function resetFakes(array $fakes): void
    {
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();
        Http::fake($fakes);
    }

    private function fakeWorld(): void
    {
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => []]]),
            'http://world-service:8000/api/v1/internal/worlds/5/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
        ]);
    }

    public function test_regenerate_of_last_assistant_queues_new_variant(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create();
        $assistant = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$assistant->id}/regenerate")
            ->assertStatus(202);

        Queue::assertPushed(GenerateAiReply::class, fn (GenerateAiReply $job): bool => $job->regenerateOfId === $assistant->id
            && $job->userMessageId === $user->id);
    }

    public function test_regenerate_of_not_last_assistant_is_422(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create();
        $first = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id]);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$first->id}/regenerate")
            ->assertUnprocessable();
    }

    public function test_regenerate_of_user_message_is_422(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create();

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$user->id}/regenerate")
            ->assertUnprocessable();
    }

    public function test_rename_auto_uses_llm_and_falls_back(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2, 'title' => 'Новый чат']);
        Message::factory()->for($chat)->create(['content' => 'Выхожу из таверны и держу факел']);
        Http::fake([
            'http://ai-orchestrator:8000/api/v1/internal/llm/rename' => Http::response(['data' => ['title' => 'Таверна и факел']]),
        ]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/rename-auto")
            ->assertOk()->assertJsonPath('data.title', 'Таверна и факел');
        $this->assertSame('Таверна и факел', $chat->fresh()->title);

        // LLM недоступен → фолбэк из первого сообщения (40 симв.)
        $this->resetFakes(['http://ai-orchestrator:8000/*' => Http::response('down', 500)]);
        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/rename-auto")
            ->assertOk();
        $this->assertSame('Выхожу из таверны и держу факел', $chat->fresh()->title);
    }

    public function test_pin_and_archive_toggle_affect_listing(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2, 'title' => 'Обычный']);

        $this->withHeaders(['X-User-Id' => '2'])->postJson("/api/v1/chats/{$chat->id}/pin")
            ->assertOk()->assertJsonPath('data.is_pinned', true);
        $this->withHeaders(['X-User-Id' => '2'])->postJson("/api/v1/chats/{$chat->id}/archive")
            ->assertOk()->assertJsonPath('data.is_archived', true);

        $this->fakeWorld();
        $this->withHeaders(['X-User-Id' => '2'])->getJson('/api/v1/chats')->assertJsonCount(0, 'data');
        $this->withHeaders(['X-User-Id' => '2'])->getJson('/api/v1/chats?archived=1')->assertJsonCount(1, 'data');
    }

    public function test_search_finds_own_chats_by_substring(): void
    {
        Chat::factory()->create(['user_id' => 2, 'title' => 'Таверна у эльфа']);
        Chat::factory()->create(['user_id' => 2, 'title' => 'Космостанция']);
        Chat::factory()->create(['user_id' => 9, 'title' => 'Таверна чужая']);

        $response = $this->withHeaders(['X-User-Id' => '2'])->getJson('/api/v1/chats/search?q=таверн');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Таверна у эльфа');
    }

    public function test_export_import_round_trip_preserves_messages_and_pins(): void
    {
        $this->fakeWorld();
        $chat = Chat::factory()->create(['user_id' => 2, 'title' => 'Таверна у эльфа']);
        $user = Message::factory()->for($chat)->create(['content' => 'Иду в лес']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Туман']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1, 'content' => 'Дождь']);
        ChatMemoryPin::factory()->for($chat)->create(['content' => 'Факел у героя']);

        $export = $this->withHeaders(['X-User-Id' => '2'])->getJson("/api/v1/chats/{$chat->id}/export");
        $export->assertOk()->assertJsonPath('data.export_version', 1)->assertJsonCount(3, 'data.messages');

        $import = $this->withHeaders(['X-User-Id' => '2'])->postJson('/api/v1/chats/import', [
            'world_id' => 5,
            'payload' => $export->json('data'),
        ]);

        $import->assertCreated();
        $copyId = $import->json('data.id');
        $this->assertNotSame($chat->id, $copyId);
        $this->assertSame(3, Message::where('chat_id', $copyId)->count());
        $this->assertSame(1, ChatMemoryPin::where('chat_id', $copyId)->count());

        // Битый payload → 422
        $this->withHeaders(['X-User-Id' => '2'])->postJson('/api/v1/chats/import', [
            'world_id' => 5,
            'payload' => ['export_version' => 99, 'chat' => ['title' => 'x'], 'messages' => []],
        ])->assertUnprocessable();
    }

    public function test_fork_from_message_copies_history_up_to_point(): void
    {
        $this->fakeWorld();
        $chat = Chat::factory()->create(['user_id' => 2, 'title' => 'Таверна у эльфа']);
        $first = Message::factory()->for($chat)->create(['content' => 'Первое']);
        $firstReply = Message::factory()->for($chat)->assistant()->create(['parent_id' => $first->id, 'variant_index' => 0]);
        $second = Message::factory()->for($chat)->create(['content' => 'Второе']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $second->id, 'variant_index' => 0]);

        $response = $this->withHeaders(['X-User-Id' => '2'])->postJson("/api/v1/messages/{$firstReply->id}/fork");

        // Форк асинхронный (TICKET-028): sync-очередь в тестах доводит операцию до done
        $response->assertStatus(202)
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('meta.forked_from_message', $firstReply->id);

        $operation = MessageOperation::query()->where('operation_id', $response->json('data.operation_id'))->firstOrFail();
        $forkId = (int) $operation->result['chat_id'];

        $this->assertSame('Форк: Таверна у эльфа', Chat::findOrFail($forkId)->title);
        $this->assertSame(2, Message::where('chat_id', $forkId)->count());
    }

    public function test_foreign_chat_manage_is_forbidden(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2, 'title' => 'Чужой']);
        $assistant = Message::factory()->for($chat)->assistant()->create(['parent_id' => null]);

        $this->withHeaders(['X-User-Id' => '9'])
            ->postJson("/api/v1/chats/{$chat->id}/rename-auto")->assertNotFound();
        $this->withHeaders(['X-User-Id' => '9'])
            ->postJson("/api/v1/chats/{$chat->id}/pin")->assertNotFound();
        $this->withHeaders(['X-User-Id' => '9'])
            ->postJson("/api/v1/messages/{$assistant->id}/fork")->assertForbidden();
    }

    public function test_variants_lists_all_with_active_flag(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create();
        $old = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Старый']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1, 'content' => 'Новый']);

        $response = $this->withHeaders(['X-User-Id' => '2'])->getJson("/api/v1/messages/{$old->id}/variants");

        $response->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.active', false)
            ->assertJsonPath('data.1.active', true)
            ->assertJsonPath('data.1.content', 'Новый');

        $this->withHeaders(['X-User-Id' => '9'])->getJson("/api/v1/messages/{$old->id}/variants")->assertForbidden();
    }
}
