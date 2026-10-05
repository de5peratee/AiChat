<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\MessageOperationUpdated;
use App\Jobs\DeleteMessageOperation;
use App\Jobs\ForkMessageOperation;
use App\Jobs\GenerateAiReply;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageOperation;
use App\Services\ChatPresenter;
use App\Services\MessageOperationService;
use App\Services\MessageService;
use App\Services\WorldClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MessageOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake([
            'http://world-service:8000/*' => Http::response(['data' => ['world' => [
                'id' => 5, 'title' => 'Мир', 'visibility' => 'public',
            ], 'persona' => null, 'locations' => []]], 200),
        ]);
    }

    private function chat(): Chat
    {
        return Chat::factory()->create(['user_id' => 2, 'world_id' => 5]);
    }

    private function pair(Chat $chat): array
    {
        $user = Message::factory()->create([
            'chat_id' => $chat->id, 'role' => 'user', 'content' => 'Иду в лес', 'status' => 'done',
        ]);
        $assistant = Message::factory()->create([
            'chat_id' => $chat->id, 'role' => 'assistant', 'content' => 'Туман', 'status' => 'done',
            'parent_id' => $user->id, 'variant_index' => 0,
        ]);

        return [$user, $assistant];
    }

    public function test_regenerate_is_idempotent_by_operation_id(): void
    {
        Queue::fake([GenerateAiReply::class]);
        $chat = $this->chat();
        [, $assistant] = $this->pair($chat);
        $operationId = (string) Str::uuid();

        $first = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$assistant->id}/regenerate", ['operation_id' => $operationId])
            ->assertStatus(202)
            ->assertJsonPath('data.operation_id', $operationId)
            ->assertJsonPath('data.status', 'queued');

        $second = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$assistant->id}/regenerate", ['operation_id' => $operationId])
            ->assertStatus(202)
            ->assertJsonPath('data.operation_id', $operationId);

        Queue::assertPushed(GenerateAiReply::class, 1);
        $this->assertSame(1, MessageOperation::query()->where('type', 'regenerate')->count());
        $this->assertSame($first->json('data.operation_id'), $second->json('data.operation_id'));
    }

    public function test_fork_endpoint_queues_operation_and_job_finishes_it(): void
    {
        Queue::fake([ForkMessageOperation::class]);
        $chat = $this->chat();
        [$user] = $this->pair($chat);

        $response = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/messages/{$user->id}/fork")
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'queued');

        Queue::assertPushed(ForkMessageOperation::class, 1);

        $operation = MessageOperation::query()->where('operation_id', $response->json('data.operation_id'))->firstOrFail();

        Event::fake([MessageOperationUpdated::class]);
        (new ForkMessageOperation($operation->id))->handle(
            app(MessageOperationService::class),
            app(WorldClient::class),
            app(ChatPresenter::class),
        );

        $operation->refresh();
        $this->assertSame('done', $operation->status);
        $this->assertNotNull($operation->result['chat_id']);
        $this->assertDatabaseHas('chats', ['id' => $operation->result['chat_id'], 'title' => 'Форк: '.$chat->title]);
        Event::assertDispatched(MessageOperationUpdated::class);
    }

    public function test_delete_message_supersedes_later_and_marks_operation_done(): void
    {
        $chat = $this->chat();
        [$user, $assistant] = $this->pair($chat);

        $this->withHeaders(['X-User-Id' => '2'])
            ->deleteJson("/api/v1/messages/{$user->id}")
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'done');

        $this->assertSoftDeleted('messages', ['id' => $user->id]);
        $this->assertSame('superseded', $assistant->fresh()->status);
        $this->assertSame($user->id, $assistant->fresh()->superseded_by);
        $this->assertDatabaseHas('message_operations', ['type' => 'delete', 'status' => 'done']);
    }

    public function test_failed_operation_is_recorded_and_broadcast(): void
    {
        $chat = $this->chat();
        $operation = app(MessageOperationService::class)->start($chat->id, MessageOperation::TYPE_DELETE, 999999);

        Event::fake([MessageOperationUpdated::class]);

        try {
            (new DeleteMessageOperation($operation->id))->handle(
                app(MessageOperationService::class),
                app(MessageService::class),
            );
            $this->fail('Ожидалось исключение о ненайденном сообщении');
        } catch (\RuntimeException) {
            // ожидаемо: очередь пометит failed и повторит по backoff
        }

        $operation->refresh();
        $this->assertSame('failed', $operation->status);
        $this->assertStringContainsString('не найдено', (string) $operation->error);
        Event::assertDispatched(MessageOperationUpdated::class);
    }

    public function test_operation_status_endpoints(): void
    {
        $chat = $this->chat();
        $operation = app(MessageOperationService::class)->start($chat->id, MessageOperation::TYPE_FORK, null);

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}/operations/{$operation->operation_id}")
            ->assertOk()
            ->assertJsonPath('data.operation_id', $operation->operation_id)
            ->assertJsonPath('data.status', 'queued');

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}/operations?active=1")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $other = Chat::factory()->create(['user_id' => 3, 'world_id' => 5]);
        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$other->id}/operations")
            ->assertForbidden();
    }
}
