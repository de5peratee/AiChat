<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Llm\FakeProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class InternalLlmApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FakeProvider::reset();
    }

    /** @return array<string, string> */
    private function internal(): array
    {
        return ['X-Internal-Token' => 'test-internal-secret'];
    }

    public function test_requires_internal_token(): void
    {
        $this->postJson('/api/v1/internal/llm/once', ['messages' => [['role' => 'user', 'content' => 'x']]])
            ->assertForbidden();
    }

    public function test_once_returns_fake_reply_and_logs(): void
    {
        FakeProvider::$nextReply = 'Добро пожаловать в таверну.';

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/once', [
            'messages' => [['role' => 'user', 'content' => 'Привет']],
            'purpose' => 'reply',
            'chat_id' => 11,
        ])->assertOk()->assertJsonPath('data.content', 'Добро пожаловать в таверну.');

        $this->assertDatabaseHas('ai_requests', ['purpose' => 'reply', 'status' => 'ok', 'chat_id' => 11]);
    }

    public function test_classify_location_returns_configured_json(): void
    {
        FakeProvider::$nextLocationResult = ['location_id' => 2, 'confidence' => 0.9, 'reason' => 'вошёл в лес'];

        $response = $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/classify-location', [
            'locations' => [
                ['id' => 1, 'name' => 'Таверна', 'description' => 'Тёплый свет'],
                ['id' => 2, 'name' => 'Тёмный лес', 'description' => 'Туман'],
            ],
            'current_location_id' => 1,
            'recent_messages' => ['Я выхожу из таверны в тёмный лес'],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.location_id', 2)
            ->assertJsonPath('data.confidence', 0.9);
        $this->assertDatabaseHas('ai_requests', ['purpose' => 'detect_location', 'status' => 'ok']);
    }

    public function test_classify_location_guards_unknown_id_from_model(): void
    {
        FakeProvider::$nextLocationResult = ['location_id' => 999, 'confidence' => 0.99, 'reason' => 'выдумал'];

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/classify-location', [
            'locations' => [['id' => 1, 'name' => 'Таверна']],
            'recent_messages' => ['Иду куда-то'],
        ])->assertOk()->assertJsonPath('data.location_id', null);
    }

    public function test_fake_auto_classifier_finds_location_by_keyword(): void
    {
        config(['ai.fake_location_auto' => true]);

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/classify-location', [
            'locations' => [
                ['id' => 1, 'name' => 'Таверна «Якорь»', 'description' => 'Тёплый свет'],
                ['id' => 2, 'name' => 'Тёмный лес', 'description' => 'Туман'],
            ],
            'current_location_id' => 1,
            'recent_messages' => ['Я выхожу из таверны и иду в тёмный лес'],
        ])->assertOk()
            ->assertJsonPath('data.location_id', 2)
            ->assertJsonPath('data.confidence', 0.92);

        // Без упоминания локации — низкая уверенность
        $low = $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/classify-location', [
            'locations' => [['id' => 1, 'name' => 'Таверна «Якорь»']],
            'recent_messages' => ['Хм, понятно'],
        ]);
        $low->assertOk()->assertJsonPath('data.location_id', null);
        $this->assertSame(0.0, (float) $low->json('data.confidence'));
    }

    public function test_summarize_returns_summary(): void
    {
        FakeProvider::$nextSummary = 'Хроника: герой вышел из таверны.';

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/summarize', [
            'transcript' => ['Герой: выхожу в лес', 'Мир: туман сгущается'],
        ])->assertOk()->assertJsonPath('data.summary', 'Хроника: герой вышел из таверны.');
    }

    public function test_rename_sanitizes_and_falls_back(): void
    {
        FakeProvider::$nextTitle = '«Таверна у эльфа»';

        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/rename', [
            'transcript' => ['Герой: привет'],
        ])->assertOk()->assertJsonPath('data.title', 'Таверна у эльфа');

        FakeProvider::$nextTitle = '';
        $this->withHeaders($this->internal())->postJson('/api/v1/internal/llm/rename', [
            'transcript' => ['Герой: привет'],
            'fallback' => 'Выхожу из таверны и держу факел',
        ])->assertOk()->assertJsonPath('data.title', 'Выхожу из таверны и держу факел');
    }

    public function test_stream_endpoint_emits_deltas_and_done(): void
    {
        FakeProvider::$nextReply = 'Туман сгущается у ворот';

        $response = $this->withHeaders($this->internal())->post('/api/v1/internal/llm/stream', [
            'messages' => [['role' => 'user', 'content' => 'Иду в лес']],
            'purpose' => 'reply',
        ]);

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('data: {"delta":"Туман "', $content);
        $this->assertStringContainsString('data: {"delta":"сгущается "', $content);
        $this->assertStringContainsString('data: [DONE]', $content);
        $this->assertDatabaseHas('ai_requests', ['purpose' => 'reply', 'status' => 'ok']);
    }

    public function test_ai_request_is_attributed_to_user(): void
    {
        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])->postJson('/api/v1/internal/llm/once', [
            'messages' => [['role' => 'user', 'content' => 'привет']],
            'user_id' => 42,
        ])->assertOk();

        $this->assertDatabaseHas('ai_requests', ['user_id' => 42, 'purpose' => 'reply']);
    }
}
