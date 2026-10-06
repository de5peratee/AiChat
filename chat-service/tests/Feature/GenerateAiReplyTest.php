<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\MessageChunk;
use App\Events\MessageCompleted;
use App\Jobs\DetectLocation;
use App\Jobs\GenerateAiReply;
use App\Jobs\SummarizeChat;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageOperation;
use App\Streaming\ArrayStreamChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class GenerateAiReplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        ArrayStreamChannel::reset();
        Cache::flush();
    }

    private function sse(array $deltas): string
    {
        $body = '';
        foreach ($deltas as $delta) {
            $body .= 'data: '.json_encode(['delta' => $delta], JSON_UNESCAPED_UNICODE)."\n\n";
        }

        return $body."data: [DONE]\n\n";
    }

    private function fakeSources(array $aiOverrides = []): void
    {
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/personas/7' => Http::response(['data' => ['persona' => [
                'id' => 7, 'name' => 'Капитан Рейн', 'definition' => 'Ты — Капитан Рейн.', 'greetings' => ['Привет'],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => [
                ['id' => 21, 'name' => 'Таверна', 'description' => 'Тёплый свет', 'is_start' => true],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => ['entries' => [], 'tokens' => 0]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса'],
                'persona' => ['name' => 'Странница', 'details' => 'x'],
            ]]),
            'http://ai-orchestrator:8000/api/v1/internal/llm/stream' => Http::response(
                $this->sse(['Туман ', 'сгущается ', 'у ворот.']),
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
            ...$aiOverrides,
        ]);
    }

    private function chat(): Chat
    {
        return Chat::factory()->create([
            'user_id' => 2,
            'world_id' => 5,
            'persona_id' => 7,
            'current_location_id' => 21,
            'prompt_snapshot' => [
                'version' => 1,
                'rendered_system' => 'Ты ведёшь историю.',
                'source' => [],
                'params' => ['temperature' => 0.8, 'top_p' => 1.0, 'max_tokens' => 1024, 'model' => 'gpt-4o-mini'],
            ],
        ]);
    }

    public function test_generates_assistant_reply_streams_chunks_and_broadcasts(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        Event::fake([MessageCompleted::class, MessageChunk::class]);
        $this->fakeSources();
        $chat = $this->chat();
        $uuid = (string) Str::uuid();

        $response = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду в лес', 'client_message_id' => $uuid]);

        $response->assertStatus(202);

        $assistant = Message::where('chat_id', $chat->id)->where('role', 'assistant')
            ->where('parent_id', '!=', null)->firstOrFail();
        $this->assertSame('done', $assistant->status);
        $this->assertSame('Туман сгущается у ворот.', $assistant->content);
        $this->assertSame('gpt-4o-mini', $assistant->model_used);

        $pending = ArrayStreamChannel::pending($uuid);
        $this->assertContains('[DONE]', $pending);
        $this->assertNotEmpty(array_filter($pending, fn ($p) => str_contains($p, 'Туман')));

        Event::assertDispatched(MessageChunk::class);
        Event::assertDispatched(MessageCompleted::class);
    }

    public function test_stop_flag_mid_stream_saves_partial_and_stops(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        Event::fake([MessageCompleted::class, MessageChunk::class]);
        $chat = $this->chat();
        $uuid = (string) Str::uuid();

        // Stop приходит уже во время стрима (в момент HTTP-запроса к LLM), а не до старта.
        $this->fakeSources([
            'http://ai-orchestrator:8000/api/v1/internal/llm/stream' => function () use ($chat) {
                Cache::put("stop:{$chat->id}", 1, 60);

                return Http::response(
                    $this->sse(['Туман ', 'сгущается ', 'у ворот.']),
                    200,
                    ['Content-Type' => 'text/event-stream'],
                );
            },
        ]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду', 'client_message_id' => $uuid])
            ->assertStatus(202);

        $assistant = Message::where('chat_id', $chat->id)->where('role', 'assistant')
            ->where('parent_id', '!=', null)->firstOrFail();
        $this->assertSame('partial', $assistant->status);
        $this->assertNull(Cache::get("stop:{$chat->id}"));
        $this->assertContains('[DONE]', ArrayStreamChannel::pending($uuid));
    }

    public function test_stop_before_generation_creates_no_reply(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        Event::fake([MessageCompleted::class, MessageChunk::class]);
        $this->fakeSources();
        $chat = $this->chat();
        Cache::put("stop:{$chat->id}", 1, 60);
        $uuid = (string) Str::uuid();

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду', 'client_message_id' => $uuid])
            ->assertStatus(202);

        // Ничего не генерировали: ответа нет, флаг погашен, поток закрыт.
        $this->assertSame(0, Message::where('chat_id', $chat->id)->where('role', 'assistant')->count());
        $this->assertNull(Cache::get("stop:{$chat->id}"));
        $this->assertContains('[DONE]', ArrayStreamChannel::pending($uuid));
    }

    public function test_provider_error_saves_failed_message_and_error_marker(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources([
            'http://ai-orchestrator:8000/api/v1/internal/llm/stream' => Http::response(
                "event: error\ndata: {\"code\":\"llm_error\",\"message\":\"пик провайдера\"}\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
        ]);
        $chat = $this->chat();
        $uuid = (string) Str::uuid();

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду', 'client_message_id' => $uuid])
            ->assertStatus(202);

        $assistant = Message::where('chat_id', $chat->id)->where('role', 'assistant')
            ->where('parent_id', '!=', null)->firstOrFail();
        $this->assertSame('failed', $assistant->status);
        $this->assertStringContainsString('пик провайдера', (string) $assistant->error);
        $this->assertNotEmpty(array_filter(ArrayStreamChannel::pending($uuid), fn ($p) => str_starts_with($p, '__ERROR__')));
    }

    public function test_regenerate_creates_next_variant(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources();
        $chat = $this->chat();
        $user = Message::factory()->for($chat)->create(['content' => 'Иду в лес']);
        $first = Message::factory()->for($chat)->assistant()->create([
            'parent_id' => $user->id, 'variant_index' => 0, 'content' => 'Старый ответ', 'status' => 'done',
        ]);

        GenerateAiReply::dispatchSync($chat->id, $user->id, $first->id);

        $variants = Message::where('parent_id', $user->id)->orderBy('variant_index')->get();
        $this->assertCount(2, $variants);
        $this->assertSame(1, $variants->last()->variant_index);
        $this->assertSame('Туман сгущается у ворот.', $variants->last()->content);
        // Старый вариант не superseded — листается свайпами
        $this->assertSame('done', $first->fresh()->status);
    }

    public function test_fifth_reply_triggers_location_detection(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources();
        $chat = $this->chat();
        Cache::put("loccheck:{$chat->id}", 4, 600); // следующий ответ — пятый

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", [
                'content' => 'Иду', 'client_message_id' => (string) Str::uuid(),
            ])->assertStatus(202);

        Queue::assertPushed(DetectLocation::class, fn (DetectLocation $job): bool => $job->chatId === $chat->id);
    }

    public function test_repeated_job_does_not_duplicate_reply(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources();
        $chat = $this->chat();
        $user = Message::factory()->for($chat)->create(['content' => 'Иду']);

        GenerateAiReply::dispatchSync($chat->id, $user->id);
        GenerateAiReply::dispatchSync($chat->id, $user->id); // повтор (retry)

        $this->assertSame(1, Message::where('parent_id', $user->id)->count());
    }

    public function test_regenerate_with_operation_is_idempotent_on_retry(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources();
        $chat = $this->chat();
        $user = Message::factory()->for($chat)->create(['content' => 'Иду в лес']);
        $first = Message::factory()->for($chat)->assistant()->create([
            'parent_id' => $user->id, 'variant_index' => 0, 'status' => 'done',
        ]);
        $operation = MessageOperation::create([
            'operation_id' => (string) Str::uuid(),
            'chat_id' => $chat->id,
            'message_id' => $first->id,
            'type' => MessageOperation::TYPE_REGENERATE,
            'status' => MessageOperation::STATUS_QUEUED,
        ]);

        GenerateAiReply::dispatchSync($chat->id, $user->id, $first->id, $operation->id);
        GenerateAiReply::dispatchSync($chat->id, $user->id, $first->id, $operation->id); // retry

        $this->assertSame(2, Message::where('parent_id', $user->id)->count());
    }

    public function test_summary_trigger_dispatches_summarize(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        // Тест про триггер суммаризации, а не про дневной лимит Free — поднимаем его.
        config(['moderation.free_daily_messages' => 100]);
        $this->fakeSources();
        $chat = $this->chat();
        $chat->update(['summary_upto_message_id' => 0]);
        // 19 «старых» сообщений + новый ответ = 20 после генерации
        for ($i = 0; $i < 19; $i++) {
            Message::factory()->for($chat)->create(['content' => "старое {$i}"]);
        }

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", [
                'content' => 'Иду', 'client_message_id' => (string) Str::uuid(),
            ])->assertStatus(202);

        Queue::assertPushed(SummarizeChat::class, fn (SummarizeChat $job): bool => $job->chatId === $chat->id);
    }
}
