<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Services\ChatContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ContextStrategyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake([
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/personas/7' => Http::response(['data' => ['persona' => [
                'id' => 7, 'name' => 'Капитан Рейн', 'definition' => 'Ты — Капитан Рейн.', 'greetings' => ['Привет'],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => []]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => ['entries' => [
                ['title' => 'Таверна', 'content' => 'В таверне тепло'],
            ], 'tokens' => 10]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса'],
                'persona' => null,
            ]]),
        ]);
    }

    /** @param array<string, mixed> $settings */
    private function chat(array $settings = []): Chat
    {
        return Chat::factory()->create([
            'user_id' => 2,
            'world_id' => 5,
            'persona_id' => 7,
            'settings' => $settings,
            'prompt_snapshot' => [
                'version' => 1,
                'rendered_system' => 'Ты ведёшь историю.',
                'source' => [],
                'params' => ['temperature' => 0.8, 'top_p' => 1.0, 'max_tokens' => 1024, 'model' => 'gpt-4o-mini'],
            ],
        ]);
    }

    public function test_layers_can_be_disabled_per_chat(): void
    {
        $chat = $this->chat(['context' => [
            'lore_enabled' => false,
            'pins_enabled' => false,
            'summary_enabled' => false,
        ]]);
        $chat->update(['summary' => 'Хроника былых дней.']);
        Message::factory()->create(['chat_id' => $chat->id, 'role' => 'user', 'content' => 'Привет', 'status' => 'done']);

        $messages = app(ChatContextBuilder::class)->build($chat);
        $system = $messages[0]['content'];

        $this->assertStringNotContainsString('Факты мира', $system);
        $this->assertStringNotContainsString('Важные факты', $system);
        $this->assertStringNotContainsString('Хроника прошлого', $system);

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'lore-matches'));
    }

    public function test_budget_trims_old_history_but_keeps_latest(): void
    {
        config(['context.max_context_tokens' => 800, 'context.recent_limit' => 40]);
        $chat = $this->chat();

        for ($i = 1; $i <= 50; $i++) {
            Message::factory()->create([
                'chat_id' => $chat->id,
                'role' => $i % 2 === 0 ? 'assistant' : 'user',
                'content' => 'Сообщение '.$i.' '.str_repeat('а', 380),
                'status' => 'done',
            ]);
        }

        $messages = app(ChatContextBuilder::class)->build($chat);

        $tokens = (int) array_sum(array_map(
            static fn (array $m): int => (int) ceil(mb_strlen($m['content']) / 4),
            $messages,
        ));

        $this->assertLessThanOrEqual(800, $tokens, 'промпт не должен превышать бюджет');
        $history = array_values(array_filter($messages, static fn (array $m): bool => $m['role'] !== 'system'));
        $this->assertLessThan(50, count($history), 'не весь диалог уходит в промпт');

        $combined = implode("\n", array_column($history, 'content'));
        $this->assertStringContainsString('Сообщение 49', $combined, 'свежие сообщения остаются');
        $this->assertStringNotContainsString('Сообщение 1 ', $combined, 'старые сообщения урезаны первыми');
    }

    public function test_estimate_is_exposed_in_chat_payload(): void
    {
        $chat = $this->chat();
        Message::factory()->create(['chat_id' => $chat->id, 'role' => 'user', 'content' => 'Привет', 'status' => 'done']);

        $response = $this->withHeaders(['X-User-Id' => '2'])->getJson("/api/v1/chats/{$chat->id}")->assertOk();

        $this->assertSame(config('context.max_context_tokens'), $response->json('data.context_estimate.limit'));
        $this->assertGreaterThan(0, (int) $response->json('data.context_estimate.tokens'));
    }

    public function test_snapshot_v1_still_produces_system_history_and_nudge(): void
    {
        $chat = $this->chat();
        Message::factory()->create(['chat_id' => $chat->id, 'role' => 'user', 'content' => 'Иду', 'status' => 'done']);

        $messages = app(ChatContextBuilder::class)->build($chat);

        $this->assertSame('system', $messages[0]['role']);
        $this->assertStringContainsString('Ты ведёшь историю.', $messages[0]['content']);
        $this->assertSame('user', $messages[1]['role']);
        $this->assertSame('system', $messages[array_key_last($messages)]['role']);
        $this->assertStringContainsString('Текущая локация', $messages[array_key_last($messages)]['content']);
    }
}
