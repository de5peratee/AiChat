<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatShare;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    private const WORLD_URL = 'http://world-service:8000/api/v1/internal/worlds/5';

    /** @param array<string, mixed> $world */
    private function fakeWorld(array $world = [], ?array $start = null, ?array $persona = null, array $locations = []): void
    {
        $worldData = array_merge([
            'id' => 5,
            'owner_id' => 2,
            'title' => 'Неоновый Эдо',
            'genre' => 'cyberpunk',
            'description' => 'Лор мира про таверну.',
            'rules' => 'Без жестокости.',
            'tone' => 'dark',
            'system_prompt' => 'Ты ведёшь историю.',
            'visibility' => 'public',
            'nsfw' => false,
            'updated_at' => '2026-10-05T00:00:00+00:00',
        ], $world);

        $locationsData = $locations !== []
            ? $locations
            : ($start !== null ? [array_merge($start, ['is_start' => true])] : []);

        $fakes = [
            self::WORLD_URL => Http::response(['data' => ['world' => $worldData, 'start_location' => $start]]),
            self::WORLD_URL.'/locations' => Http::response(['data' => ['locations' => $locationsData]]),
            self::WORLD_URL.'/lore-matches' => Http::response(['data' => ['entries' => [], 'tokens' => 0]]),
            self::WORLD_URL.'/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
            self::WORLD_URL.'/personas/7' => $persona !== null
                ? Http::response(['data' => ['persona' => $persona]])
                : Http::response(['message' => 'Not found'], 404),
            'http://auth-service:8000/api/v1/internal/users/*' => Http::response(['data' => [
                'user' => ['id' => 2, 'name' => 'Алиса', 'plan' => 'free', 'age_confirmed' => true],
                'persona' => null,
            ]]),
        ];
        Http::fake($fakes);
    }

    /** @return array<string, mixed> */
    private function personaPayload(): array
    {
        return [
            'id' => 7,
            'world_id' => 5,
            'name' => 'Капитан Рейн',
            'tagline' => 'Дерзкий капитан',
            'definition' => "Ты — Капитан Рейн.\n\nХарактер: дерзкий.",
            'greetings' => ['Палуба скрипит. «Ты кто такой, {{user}}?»'],
            'speaking_style' => 'Отрывисто.',
        ];
    }

    public function test_store_creates_chat_with_snapshot_greeting_and_counter(): void
    {
        $this->fakeWorld(
            start: ['id' => 21, 'name' => 'Таверна', 'description' => 'Тёплый свет'],
            persona: $this->personaPayload(),
        );

        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', [
            'world_id' => 5,
            'persona_id' => 7,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Новый чат')
            ->assertJsonPath('data.current_location.id', 21)
            ->assertJsonPath('data.world_title', 'Неоновый Эдо')
            ->assertJsonPath('data.persona_name', 'Капитан Рейн');

        $chat = Chat::findOrFail($response->json('data.id'));
        $this->assertStringContainsString('Лор мира про таверну', $chat->prompt_snapshot['rendered_system']);
        $this->assertStringContainsString('Ты — Капитан Рейн', $chat->prompt_snapshot['rendered_system']);
        $this->assertDatabaseHas('messages', [
            'chat_id' => $chat->id,
            'role' => 'assistant',
            'content' => 'Палуба скрипит. «Ты кто такой, {{user}}?»',
        ]);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/chats-count')
            && $request['delta'] === 1);
    }

    public function test_store_with_template_uses_template_params_and_placeholders(): void
    {
        $this->fakeWorld(start: null);
        Http::fake([
            self::WORLD_URL => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            self::WORLD_URL.'/locations' => Http::response(['data' => ['locations' => []]]),
            self::WORLD_URL.'/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
            'http://world-service:8000/api/v1/internal/prompt-templates/3*' => Http::response(['data' => ['template' => [
                'id' => 3, 'name' => 'Эпик', 'system_prompt_body' => 'СТИЛЬ {{persona}} || {{world_lore}}',
                'temperature' => 1.1, 'top_p' => 0.9, 'max_tokens' => 2048, 'model' => 'gpt-4o', 'is_system' => true,
            ]]]),
        ]);

        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', [
            'world_id' => 5,
            'prompt_template_id' => 3,
        ]);

        $response->assertCreated();
        $snapshot = $response->json('data.prompt_snapshot');
        $this->assertSame(1.1, $snapshot['params']['temperature']);
        $this->assertSame('gpt-4o', $snapshot['params']['model']);
        $this->assertStringContainsString('Лор', $snapshot['rendered_system']);
        $this->assertStringContainsString('Персона не выбрана.', $snapshot['rendered_system']);
    }

    public function test_store_with_explicit_model_overrides_template(): void
    {
        $this->fakeWorld(start: null);
        Http::fake([
            self::WORLD_URL => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            self::WORLD_URL.'/locations' => Http::response(['data' => ['locations' => []]]),
            self::WORLD_URL.'/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
            'http://world-service:8000/api/v1/internal/prompt-templates/3*' => Http::response(['data' => ['template' => [
                'id' => 3, 'name' => 'Эпик', 'system_prompt_body' => 'СТИЛЬ', 'temperature' => 1.1, 'top_p' => 0.9,
                'max_tokens' => 2048, 'model' => 'gpt-4o', 'is_system' => true,
            ]]]),
        ]);

        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', [
            'world_id' => 5,
            'prompt_template_id' => 3,
            'model' => 'fake-model',
        ]);

        $response->assertCreated();
        $this->assertSame('fake-model', $response->json('data.prompt_snapshot.params.model'));
    }

    public function test_foreign_private_world_forbidden(): void
    {
        $this->fakeWorld(['owner_id' => 99, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/chats', ['world_id' => 5])
            ->assertForbidden();
    }

    public function test_foreign_public_world_forbidden_copy_first(): void
    {
        // Мир — шаблон: даже публичный чужой мир нельзя играть без копии себе.
        $this->fakeWorld(['owner_id' => 99, 'visibility' => 'public']);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/chats', ['world_id' => 5])
            ->assertForbidden()
            ->assertJsonPath('message', 'Это чужой мир. Скопируйте его себе, чтобы начать чат.');
    }

    public function test_unknown_world_404(): void
    {
        Http::fake([self::WORLD_URL => Http::response(['message' => 'Not found'], 404)]);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/chats', ['world_id' => 5])
            ->assertNotFound();
    }

    public function test_persona_from_another_world_422(): void
    {
        $this->fakeWorld(persona: null);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/chats', ['world_id' => 5, 'persona_id' => 7])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['persona_id']]);
    }

    public function test_invisible_template_forbidden(): void
    {
        $this->fakeWorld();
        Http::fake([
            self::WORLD_URL => Http::response(['data' => ['world' => [
                'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
                'description' => 'Лор', 'rules' => null, 'updated_at' => null,
            ], 'start_location' => null]]),
            self::WORLD_URL.'/locations' => Http::response(['data' => ['locations' => []]]),
            self::WORLD_URL.'/chats-count' => Http::response(['data' => ['chats_count' => 1]]),
            'http://world-service:8000/api/v1/internal/prompt-templates/3*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/chats', ['world_id' => 5, 'prompt_template_id' => 3])
            ->assertForbidden();
    }

    /** Полный сброс стабов: Http::fake() дописывает правила, а не заменяет (важно при пере-фейке того же URL). */
    private function resetFakes(array $fakes): void
    {
        Http::swap(new HttpFactory);
        Http::preventStrayRequests();
        Http::fake($fakes);
    }

    public function test_snapshot_frozen_until_template_or_model_changes(): void
    {
        $this->fakeWorld(start: null);
        $create = $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', ['world_id' => 5]);
        $chat = Chat::findOrFail($create->json('data.id'));
        $original = $chat->prompt_snapshot['rendered_system'];

        // Мир изменился, но чат создан раньше — snapshot не должен поменяться
        $this->resetFakes([self::WORLD_URL => Http::response(['data' => ['world' => [
            'id' => 5, 'owner_id' => 2, 'title' => 'Мир', 'visibility' => 'public',
            'description' => 'НОВЫЙ ЛОР', 'rules' => null, 'updated_at' => null,
        ], 'start_location' => null]])]);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/chats/{$chat->id}", ['title' => 'Переименован'])
            ->assertOk();
        $this->assertSame($original, $chat->fresh()->prompt_snapshot['rendered_system']);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/chats/{$chat->id}", ['model' => 'gpt-4o'])
            ->assertOk();
        $updated = $chat->fresh()->prompt_snapshot;
        $this->assertSame('gpt-4o', $updated['params']['model']);
        $this->assertStringContainsString('НОВЫЙ ЛОР', $updated['rendered_system']);
    }

    public function test_patch_prompt_params_override_snapshot_per_chat(): void
    {
        $this->fakeWorld(start: null);
        $create = $this->withHeaders($this->asUser(2))->postJson('/api/v1/chats', ['world_id' => 5]);
        $chat = Chat::findOrFail($create->json('data.id'));

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/chats/{$chat->id}", ['temperature' => 1.5, 'top_p' => 0.7, 'max_tokens' => 512])
            ->assertOk();
        $params = $chat->fresh()->prompt_snapshot['params'];
        $this->assertSame(1.5, $params['temperature']);
        $this->assertSame(0.7, $params['top_p']);
        $this->assertSame(512, $params['max_tokens']);

        // Мусор отклоняется, чужой чат недоступен
        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/chats/{$chat->id}", ['temperature' => 5])
            ->assertStatus(422);
        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/chats/{$chat->id}", ['max_tokens' => 10])
            ->assertStatus(422);
    }

    public function test_show_is_participant_only(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $this->fakeWorld();

        $this->withHeaders($this->asUser(9))->getJson("/api/v1/chats/{$chat->id}")->assertNotFound();
        $this->withHeaders($this->asUser(2))->getJson("/api/v1/chats/{$chat->id}")
            ->assertOk()->assertJsonPath('data.prompt_snapshot.version', 1);
    }

    public function test_index_hides_archived_shows_pinned_first_and_filters_world(): void
    {
        Chat::factory()->create(['user_id' => 2, 'title' => 'Обычный', 'last_message_at' => now()->subHour()]);
        Chat::factory()->create(['user_id' => 2, 'title' => 'Закреплённый', 'is_pinned' => true, 'last_message_at' => now()->subDay()]);
        Chat::factory()->create(['user_id' => 2, 'title' => 'Архивный', 'is_archived' => true]);
        Chat::factory()->create(['user_id' => 9, 'title' => 'Чужой']);
        Chat::factory()->create(['user_id' => 2, 'title' => 'Другой мир', 'world_id' => 8]);
        $this->fakeWorld();

        $response = $this->withHeaders($this->asUser(2))->getJson('/api/v1/chats');

        $response->assertOk()->assertJsonCount(3, 'data');
        $this->assertSame('Закреплённый', $response->json('data.0.title'));

        $filtered = $this->withHeaders($this->asUser(2))->getJson('/api/v1/chats?world_id=8');
        $filtered->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Другой мир');

        $archived = $this->withHeaders($this->asUser(2))->getJson('/api/v1/chats?archived=1');
        $archived->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Архивный');
    }

    public function test_destroy_soft_deletes_and_decrements_counter(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $this->fakeWorld();

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/chats/{$chat->id}")->assertNoContent();

        $this->assertSoftDeleted('chats', ['id' => $chat->id]);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/chats-count')
            && $request['delta'] === -1);
    }

    public function test_internal_members_endpoint_requires_token(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $this->fakeWorld();

        $this->getJson("/api/v1/internal/chats/{$chat->id}/members")->assertForbidden();

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->getJson("/api/v1/internal/chats/{$chat->id}/members")
            ->assertOk()
            ->assertJsonPath('data.members.0', 2)
            ->assertJsonPath('data.world_owner_id', 2);
    }

    public function test_internal_user_cache_forget_clears_auth_client_cache(): void
    {
        Cache::put('auth:user:7', ['id' => 7, 'name' => 'Старое'], 60);

        $this->deleteJson('/api/v1/internal/users/7/cache')->assertForbidden();

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->deleteJson('/api/v1/internal/users/7/cache')
            ->assertOk()
            ->assertJsonPath('data.forgotten', true);

        $this->assertNull(Cache::get('auth:user:7'));
    }

    public function test_internal_world_cache_forget_clears_world_client_cache(): void
    {
        Cache::put('world:9', ['title' => 'Старое'], 60);
        Cache::put('world:9:locations', [['id' => 1]], 60);

        $this->deleteJson('/api/v1/internal/worlds/9/cache')->assertForbidden();

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->deleteJson('/api/v1/internal/worlds/9/cache')
            ->assertOk()
            ->assertJsonPath('data.forgotten', true);

        $this->assertNull(Cache::get('world:9'));
        $this->assertNull(Cache::get('world:9:locations'));
    }

    public function test_chat_share_flow(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        Message::factory()->for($chat)->count(2)->create();
        $this->fakeWorld();

        $share = $this->withHeaders($this->asUser(2))->postJson("/api/v1/chats/{$chat->id}/share");
        $share->assertCreated();
        $token = $share->json('data.token');
        $this->assertSame(32, strlen($token));
        $this->assertStringContainsString('/shared/chats/'.$token, $share->json('data.url'));

        // Публичная лента без авторизации
        $public = $this->getJson("/api/v1/shared/chats/{$token}");
        $public->assertOk()
            ->assertJsonPath('data.world_title', 'Неоновый Эдо')
            ->assertJsonCount(2, 'data.messages');
        $this->assertStringNotContainsString('prompt_snapshot', $public->getContent());

        // Чужой не может расшарить
        $this->withHeaders($this->asUser(9))->postJson("/api/v1/chats/{$chat->id}/share")->assertForbidden();

        // Отзыв
        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/chats/{$chat->id}/share")->assertNoContent();
        $this->getJson("/api/v1/shared/chats/{$token}")->assertNotFound();
    }

    public function test_expired_chat_share_returns_410(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2]);
        $share = ChatShare::factory()->for($chat)->expired()->create();
        $this->fakeWorld();

        $this->getJson("/api/v1/shared/chats/{$share->share_token}")->assertGone();
    }

    public function test_internal_world_chats_count_and_destroy(): void
    {
        $chat = Chat::factory()->create(['user_id' => 2, 'world_id' => 777]);
        Message::factory()->for($chat)->create();

        $headers = ['X-Internal-Token' => 'test-internal-secret'];

        $this->withHeaders($headers)->getJson('/api/v1/internal/worlds/777/chats-count')
            ->assertOk()
            ->assertJsonPath('data.count', 1);

        $this->withHeaders($headers)->deleteJson('/api/v1/internal/worlds/777/chats')
            ->assertOk()
            ->assertJsonPath('data.deleted', 1);

        $this->assertSoftDeleted('chats', ['id' => $chat->id]);
        $this->assertSoftDeleted('messages', ['chat_id' => $chat->id]);

        $this->withHeaders($headers)->deleteJson('/api/v1/internal/worlds/777/chats')
            ->assertOk()
            ->assertJsonPath('data.deleted', 0);
    }
}
