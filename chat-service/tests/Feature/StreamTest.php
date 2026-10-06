<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Chat;
use App\Streaming\ArrayStreamChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class StreamTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = '550e8400-e29b-41d4-a716-446655440000';

    protected function setUp(): void
    {
        parent::setUp();
        ArrayStreamChannel::reset();
    }

    private function channel(): ArrayStreamChannel
    {
        return app(ArrayStreamChannel::class);
    }

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    public function test_stream_sets_sse_headers_and_delivers_chunks_in_order(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $channel = $this->channel();
        $channel->push(self::CLIENT_ID, json_encode(['delta' => 'Туман '], JSON_UNESCAPED_UNICODE));
        $channel->push(self::CLIENT_ID, json_encode(['delta' => 'сгущается'], JSON_UNESCAPED_UNICODE));
        $channel->push(self::CLIENT_ID, '[DONE]');

        $response = $this->withHeaders($this->asUser(2))
            ->get("/api/v1/chats/{$chat->id}/stream?client_message_id=".self::CLIENT_ID);

        $response->assertOk();
        $this->assertStringStartsWith('text/event-stream', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no', $response->headers->get('X-Accel-Buffering'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('data: {"delta":"Туман "}', $content);
        $this->assertStringContainsString('data: {"delta":"сгущается"}', $content);
        $this->assertStringContainsString('data: [DONE]', $content);
        $this->assertTrue(strpos($content, 'Туман') < strpos($content, 'сгущается'));

        // Ключ канала вычищается после [DONE]
        $this->assertSame([], ArrayStreamChannel::pending(self::CLIENT_ID));
    }

    public function test_stop_flag_ends_stream_with_stopped_event(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        Cache::put("stop:{$chat->id}", 1, 60);

        $response = $this->withHeaders($this->asUser(2))
            ->get("/api/v1/chats/{$chat->id}/stream?client_message_id=".self::CLIENT_ID);

        $content = $response->streamedContent();
        $this->assertStringContainsString('event: stopped', $content);
        // SSE только «подглядывает» за флагом (не forget) — иначе job не увидел бы stop.
        $this->assertNotNull(Cache::get("stop:{$chat->id}"));
    }

    public function test_error_marker_emits_error_event(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $this->channel()->push(self::CLIENT_ID, '__ERROR__{"code":"llm_timeout"}');

        $content = $this->withHeaders($this->asUser(2))
            ->get("/api/v1/chats/{$chat->id}/stream?client_message_id=".self::CLIENT_ID)
            ->streamedContent();

        $this->assertStringContainsString('event: error', $content);
        $this->assertStringContainsString('llm_timeout', $content);
    }

    public function test_validation_and_access(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);

        $this->withHeaders($this->asUser(2))->getJson("/api/v1/chats/{$chat->id}/stream")->assertUnprocessable();
        $this->withHeaders($this->asUser(9))
            ->get("/api/v1/chats/{$chat->id}/stream?client_message_id=".self::CLIENT_ID)
            ->assertNotFound();
    }
}
