<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\DetectLocation;
use App\Jobs\SummarizeChat;
use App\Models\Chat;
use App\Services\AiProviderCatalog;
use App\Streaming\ArrayStreamChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProviderSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ArrayStreamChannel::reset();
        Cache::flush();
    }

    /** @param array<int, array<string, mixed>> $providers */
    private function fakeSources(array $providers = [], bool $pro = true): void
    {
        Http::fake([
            'http://ai-orchestrator:8000/api/v1/internal/providers/available' => Http::response(['data' => $providers]),
            'http://world-service:8000/api/v1/internal/worlds/5' => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            'http://world-service:8000/api/v1/internal/worlds/5/personas/7' => Http::response(['data' => ['persona' => [
                'id' => 7, 'name' => 'Капитан Рейн', 'definition' => 'Ты — Капитан Рейн.', 'greetings' => ['Привет'],
            ]]]),
            'http://world-service:8000/api/v1/internal/worlds/5/locations' => Http::response(['data' => ['locations' => []]]),
            'http://world-service:8000/api/v1/internal/worlds/5/lore-matches' => Http::response(['data' => ['entries' => [], 'tokens' => 0]]),
            'http://world-service:8000/api/v1/internal/worlds/5/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
            'http://auth-service:8000/api/v1/internal/users/2' => Http::response(['data' => [
                'user' => [
                    'id' => 2,
                    'name' => 'Алиса',
                    'plan' => $pro ? 'pro' : 'free',
                    'entitlements' => [
                        'plan' => $pro ? 'pro' : 'free',
                        'daily_messages' => $pro ? null : 50,
                        'worlds' => $pro ? null : 3,
                        'recent_context' => $pro ? 15 : 8,
                        'pins' => $pro ? 30 : 10,
                        'providers' => $pro ? 'all' : 'default',
                        'custom_prompts' => $pro,
                        'voice' => true,
                    ],
                ],
                'persona' => null,
            ]]),
            'http://ai-orchestrator:8000/api/v1/internal/llm/stream' => Http::response(
                "data: {\"delta\":\"ok\"}\n\ndata: [DONE]\n\n",
                200,
                ['Content-Type' => 'text/event-stream'],
            ),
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

    /** @return array<int, array<string, mixed>> */
    private function catalog(): array
    {
        return [
            ['slug' => 'fake', 'name' => 'Fake', 'models' => ['fake-model'], 'default_model' => 'fake-model', 'is_default' => true],
            ['slug' => 'openrouter', 'name' => 'OpenRouter', 'models' => ['openai/gpt-4o-mini'], 'default_model' => 'openai/gpt-4o-mini', 'is_default' => false],
        ];
    }

    public function test_patch_provider_validates_and_stores_in_settings(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['provider' => 'openrouter'])
            ->assertOk();

        $this->assertSame('openrouter', $chat->fresh()->settings['provider']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['provider' => 'removed'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('provider');
    }

    public function test_generation_sends_enabled_provider_slug_to_llm(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'openrouter']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду', 'client_message_id' => (string) Str::uuid()])
            ->assertStatus(202);

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/api/v1/internal/llm/stream')
            && $request['provider'] === 'openrouter');

        $this->assertSame('openrouter', $chat->fresh()->settings['provider']);
    }

    public function test_disabled_provider_is_reset_to_default_before_generation(): void
    {
        Queue::fake([DetectLocation::class, SummarizeChat::class]);
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'disabled-provider']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->postJson("/api/v1/chats/{$chat->id}/messages", ['content' => 'Иду', 'client_message_id' => (string) Str::uuid()])
            ->assertStatus(202);

        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/api/v1/internal/llm/stream')
            && ($request['provider'] ?? null) === null);

        $this->assertArrayNotHasKey('provider', $chat->fresh()->settings ?? []);
    }

    public function test_chat_resource_exposes_effective_provider_and_reset_flag(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'disabled-provider']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}")
            ->assertOk()
            ->assertJsonPath('data.provider', 'fake')
            ->assertJsonPath('data.provider_reset', true);

        $chat->update(['settings' => ['provider' => 'openrouter']]);

        $this->withHeaders(['X-User-Id' => '2'])
            ->getJson("/api/v1/chats/{$chat->id}")
            ->assertOk()
            ->assertJsonPath('data.provider', 'openrouter')
            ->assertJsonPath('data.provider_reset', false);
    }

    public function test_arbitrary_settings_keys_are_ignored(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'openrouter']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", [
                'settings' => ['evil' => 'x', 'context' => ['max_context_tokens' => 5000, 'bogus' => 1]],
            ])
            ->assertOk();

        $settings = $chat->fresh()->settings;
        $this->assertArrayNotHasKey('evil', $settings);
        $this->assertSame(5000, $settings['context']['max_context_tokens']);
        $this->assertArrayNotHasKey('bogus', $settings['context']);
        $this->assertSame('openrouter', $settings['provider']);
    }

    public function test_provider_inside_settings_is_still_validated(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['settings' => ['provider' => 'removed']])
            ->assertStatus(422)
            ->assertJsonValidationErrors('provider');
    }

    public function test_internal_provider_reset_moves_chats_to_default(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'disabled-provider']);

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->postJson('/api/v1/internal/providers/reset', [
                'disabled_slug' => 'disabled-provider',
                'default_slug' => 'fake',
            ])
            ->assertOk()
            ->assertJsonPath('data.reset', 1)
            ->assertJsonPath('data.default', 'fake');

        $this->assertSame('fake', $chat->fresh()->settings['provider']);
    }

    public function test_catalog_falls_back_to_empty_when_ai_service_unavailable(): void
    {
        Http::fake(['*' => Http::response('down', 500)]);
        app(AiProviderCatalog::class)->forget();

        $this->assertSame([], app(AiProviderCatalog::class)->catalog());
        $this->assertNull(app(AiProviderCatalog::class)->effective('openrouter'));
    }

    public function test_free_plan_cannot_switch_provider(): void
    {
        $this->fakeSources($this->catalog(), pro: false);
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['provider' => 'openrouter'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('provider');

        $this->assertArrayNotHasKey('provider', $chat->fresh()->settings ?? []);
    }

    public function test_patch_model_derives_provider_when_not_explicit(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['model' => 'openai/gpt-4o-mini'])
            ->assertOk();

        // Провайдер скрыт: выводим openrouter из модели.
        $this->assertSame('openrouter', $chat->fresh()->settings['provider']);
    }

    public function test_patch_model_does_not_switch_provider_for_free_non_default(): void
    {
        $this->fakeSources($this->catalog(), pro: false);
        $chat = $this->chat();

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['model' => 'openai/gpt-4o-mini'])
            ->assertOk();

        // Free не уходит с базового провайдера: модель меняется, провайдер — нет.
        $this->assertArrayNotHasKey('provider', $chat->fresh()->settings ?? []);
    }

    public function test_explicit_provider_wins_over_model_derivation(): void
    {
        $this->fakeSources($this->catalog());
        $chat = $this->chat(['provider' => 'fake']);

        $this->withHeaders(['X-User-Id' => '2'])
            ->patchJson("/api/v1/chats/{$chat->id}", ['model' => 'openai/gpt-4o-mini', 'provider' => 'fake'])
            ->assertOk();

        $this->assertSame('fake', $chat->fresh()->settings['provider']);
    }

    public function test_create_with_model_derives_provider(): void
    {
        $this->fakeSources($this->catalog());

        $response = $this->withHeaders(['X-User-Id' => '2'])
            ->postJson('/api/v1/chats', ['world_id' => 5, 'model' => 'openai/gpt-4o-mini'])
            ->assertCreated();

        $chat = Chat::findOrFail($response->json('data.id'));
        $this->assertSame('openrouter', $chat->settings['provider']);
        $this->assertSame('openai/gpt-4o-mini', $chat->prompt_snapshot['params']['model']);
    }
}
