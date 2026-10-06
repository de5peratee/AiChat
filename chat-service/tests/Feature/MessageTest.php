<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\GenerateAiReply;
use App\Models\Chat;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MessageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/*' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'visibility' => 'public', 'nsfw' => false,
            ], 'start_location' => null]]),
            'http://auth-service:8000/api/v1/internal/users/*' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса', 'plan' => 'free', 'age_confirmed' => true],
                'persona' => null,
            ]]),
            'http://ai-orchestrator:8000/*' => Http::response(['data' => ['balance_after' => 999]]),
        ]);
    }

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    public function test_send_is_idempotent_by_client_message_id(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $uuid = (string) Str::uuid();

        $first = $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/messages", [
            'content' => 'Я выхожу из таверны',
            'client_message_id' => $uuid,
        ]);
        $second = $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/messages", [
            'content' => 'Я выхожу из таверны',
            'client_message_id' => $uuid,
        ]);

        $first->assertStatus(202)->assertJsonPath('data.status', 'done');
        $second->assertOk()->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertSame(1, Message::where('client_message_id', $uuid)->count());
        Queue::assertPushed(GenerateAiReply::class, 1);
    }

    public function test_same_uuid_in_another_chat_is_rejected(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $other = Chat::factory()->create(['user_id' => 2]);
        $uuid = (string) Str::uuid();
        Message::factory()->for($chat)->create(['client_message_id' => $uuid]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$other->id}/messages", [
            'content' => 'Привет',
            'client_message_id' => $uuid,
        ])->assertUnprocessable();
    }

    public function test_validation_rejects_empty_and_too_long_content(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/messages", [
            'content' => '',
            'client_message_id' => (string) Str::uuid(),
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['content']]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/messages", [
            'content' => str_repeat('x', 8001),
            'client_message_id' => (string) Str::uuid(),
        ])->assertUnprocessable();
    }

    public function test_foreign_chat_forbidden(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->withHeaders($this->asUser(9))->postJson("/api/v1/chats/{$chat->id}/messages", [
            'content' => 'Взлом',
            'client_message_id' => (string) Str::uuid(),
        ])->assertForbidden();
    }

    public function test_queue_of_second_message_while_lock_present(): void
    {
        Queue::fake();
        Queue::assertNothingPushed();
        $chat = Chat::factory()->create(['user_id' => 2]);
        Cache::put("gen:{$chat->id}", 1, 120); // «первая генерация идёт»

        foreach (['Первое', 'Второе'] as $text) {
            $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/messages", [
                'content' => $text,
                'client_message_id' => (string) Str::uuid(),
            ])->assertStatus(202);
        }

        Queue::assertPushed(GenerateAiReply::class, 2);
    }

    public function test_edit_supersedes_branch_and_dispatches(): void
    {
        Queue::fake();
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create(['content' => 'Старое', 'parent_id' => null]);
        $reply = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0]);

        $response = $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$user->id}/edit", [
            'content' => 'Новое с факелом',
            'client_message_id' => (string) Str::uuid(),
        ]);

        $response->assertStatus(202);
        $this->assertSame('superseded', $user->fresh()->status);
        $this->assertSame('superseded', $reply->fresh()->status);
        $new = Message::findOrFail($response->json('data.id'));
        $this->assertSame('user', $new->role);
        $this->assertSame($user->parent_id, $new->parent_id);
        Queue::assertPushed(GenerateAiReply::class, fn ($job): bool => $job->userMessageId === $new->id);
    }

    public function test_edit_assistant_message_is_rejected(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $assistant = Message::factory()->for($chat)->assistant()->create();

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$assistant->id}/edit", [
            'content' => 'Нельзя',
            'client_message_id' => (string) Str::uuid(),
        ])->assertUnprocessable();
    }

    public function test_rate_twice_keeps_last_and_unrate_resets(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $message = Message::factory()->for($chat)->assistant()->create();

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$message->id}/rate", ['value' => -1])
            ->assertOk()->assertJsonPath('data.rating', -1);
        $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$message->id}/rate", ['value' => 1])
            ->assertOk()->assertJsonPath('data.rating', 1);
        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/messages/{$message->id}/rate")
            ->assertOk()->assertJsonPath('data.rating', null);

        $this->withHeaders($this->asUser(9))->postJson("/api/v1/messages/{$message->id}/rate", ['value' => 1])
            ->assertForbidden();
    }

    public function test_stop_sets_redis_flag(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/stop")->assertStatus(202);

        $this->assertNotNull(Cache::get("stop:{$chat->id}"));
        $this->withHeaders($this->asUser(9))->postJson("/api/v1/chats/{$chat->id}/stop")->assertNotFound();
    }

    public function test_delete_user_message_supersedes_following(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create();
        $reply = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id]);

        $response = $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/messages/{$user->id}")->assertStatus(202);
        $response->assertJsonPath('data.status', 'done');
        $this->assertDatabaseHas('message_operations', ['type' => 'delete', 'status' => 'done']);

        $this->assertSoftDeleted('messages', ['id' => $user->id]);
        $this->assertSame('superseded', $reply->fresh()->status);
    }

    public function test_index_paginates_by_cursor_and_returns_active_variants(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create(['parent_id' => null]);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Вариант 0']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1, 'content' => 'Вариант 1']);
        Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 2, 'content' => 'Вариант 2']);
        Message::factory()->for($chat)->create(); // ещё одно user-сообщение

        $page1 = $this->withHeaders($this->asUser(2))->getJson("/api/v1/chats/{$chat->id}/messages?per_page=2");
        $page1->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame('Вариант 2', $page1->json('data.1.content'));
        $this->assertSame(3, $page1->json('data.1.variants_count'));
        $this->assertNotNull($page1->json('meta.next_cursor'));

        $page2 = $this->withHeaders($this->asUser(2))->getJson(
            "/api/v1/chats/{$chat->id}/messages?per_page=2&cursor={$page1->json('meta.next_cursor')}"
        );
        $page2->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_select_variant_activates_it_and_supersedes_later_branch(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create(['parent_id' => null]);
        $v0 = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Вариант 0']);
        $v1 = Message::factory()->for($chat)->assistant()->create(['parent_id' => $user->id, 'variant_index' => 1, 'content' => 'Вариант 1']);
        $later = Message::factory()->for($chat)->create(['parent_id' => $v1->id]);
        $laterReply = Message::factory()->for($chat)->assistant()->create(['parent_id' => $later->id, 'variant_index' => 0]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$v0->id}/select-variant")
            ->assertOk()->assertJsonPath('data.active_variant_id', $v0->id);

        $this->assertSame('done', $v0->fresh()->status);
        $this->assertSame('superseded', $v1->fresh()->status);
        $this->assertSame('superseded', $later->fresh()->status);
        $this->assertSame('superseded', $laterReply->fresh()->status);

        // Лента отдаёт выбранный вариант и уже не содержит поздних сообщений.
        $contents = array_column(
            $this->withHeaders($this->asUser(2))->getJson("/api/v1/chats/{$chat->id}/messages")->json('data'),
            'content',
        );
        $this->assertContains('Вариант 0', $contents);
        $this->assertNotContains('Вариант 1', $contents);
        $this->assertNotContains($later->content, $contents);
    }

    public function test_select_variant_rejects_user_message(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $user = Message::factory()->for($chat)->create(['parent_id' => null]);

        $this->withHeaders($this->asUser(2))->postJson("/api/v1/messages/{$user->id}/select-variant")
            ->assertUnprocessable();
    }
}
