<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\World;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class WorldTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id, bool $admin = false): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => $admin ? '1' : '0'];
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Неоновый Эдо',
            'tagline' => 'Киберпанк-самураи в неоне',
            'genre' => 'cyberpunk',
            'tags' => ['cozy-mystery', 'enemies-to-lovers'],
            'description' => 'Город, где таверна у канала прячет древний сервер.',
            'rules' => 'Без лишней жестокости.',
            'tone' => 'dark',
            'visibility' => 'public',
        ], $overrides);
    }

    public function test_store_builds_system_prompt(): void
    {
        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/worlds', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.owner_id', 2)
            ->assertJsonPath('data.genre', 'cyberpunk');
        $prompt = $response->json('data.system_prompt');
        $this->assertStringContainsString('Неоновый Эдо', $prompt);
        $this->assertStringContainsString('cyberpunk', $prompt);
        $this->assertStringContainsString('Без лишней жестокости.', $prompt);
    }

    public function test_guest_cannot_create(): void
    {
        // Напрямую в сервис без gateway-заголовков: authorize → 403 (гостей режет gateway 401)
        $this->postJson('/api/v1/worlds', $this->payload())->assertForbidden();
    }

    public function test_validation_rejects_bad_genre_and_tagline(): void
    {
        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/worlds', $this->payload([
            'genre' => 'western',
            'tagline' => str_repeat('x', 121),
            'tags' => ['Bad_Tag!'],
        ]));

        $response->assertUnprocessable()->assertJsonStructure(['errors' => ['genre', 'tagline', 'tags.0']]);
    }

    public function test_stranger_cannot_patch_private_world(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(9))->patchJson(
            "/api/v1/worlds/{$world->id}",
            ['title' => 'Взлом']
        )->assertForbidden();
    }

    public function test_stranger_gets_404_on_private_world(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(9))->getJson("/api/v1/worlds/{$world->id}")->assertNotFound();
        $this->getJson("/api/v1/worlds/{$world->id}")->assertNotFound();
    }

    public function test_owner_patches_and_prompt_rebuilds(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'description' => 'Старый лор']);

        $response = $this->withHeaders($this->asUser(2))->patchJson(
            "/api/v1/worlds/{$world->id}",
            ['description' => 'Новый лор про таверну']
        );

        $response->assertOk();
        $this->assertStringContainsString('Новый лор про таверну', $response->json('data.system_prompt'));
    }

    public function test_search_finds_by_title_and_tagline(): void
    {
        World::factory()->public()->create(['title' => 'Таверна у канала', 'description' => 'Тихое место']);
        World::factory()->public()->create(['title' => 'Космостанция', 'description' => 'Орбита']);

        $response = $this->getJson('/api/v1/worlds?search=таверна');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame('Таверна у канала', $response->json('data.0.title'));
    }

    public function test_tag_filter_uses_pg_array_operator(): void
    {
        World::factory()->public()->create(['tags' => ['cozy-mystery']]);
        World::factory()->public()->create(['tags' => ['space-opera']]);

        $response = $this->getJson('/api/v1/worlds?tag=cozy-mystery');

        $response->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_index_lists_public_for_guests_and_own_for_owner(): void
    {
        World::factory()->public()->create(['owner_id' => 2]);
        World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);
        World::factory()->create(['owner_id' => 9, 'visibility' => 'private']);

        $this->getJson('/api/v1/worlds')->assertOk()->assertJsonCount(1, 'data');

        $mine = $this->withHeaders($this->asUser(2))->getJson('/api/v1/worlds');
        $mine->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_owner_id(): void
    {
        World::factory()->public()->count(2)->create(['owner_id' => 9]);
        World::factory()->create(['owner_id' => 9, 'visibility' => 'private']);
        World::factory()->public()->create(['owner_id' => 2]);

        // Чужой профиль: только публичные миры автора.
        $this->getJson('/api/v1/worlds?owner_id=9')->assertOk()->assertJsonCount(2, 'data');

        // Сам автор видит и свои приватные.
        $this->withHeaders($this->asUser(9))->getJson('/api/v1/worlds?owner_id=9')
            ->assertOk()->assertJsonCount(3, 'data');

        // Пришедший в профиль автор не видит чужих приватных.
        $this->withHeaders($this->asUser(2))->getJson('/api/v1/worlds?owner_id=9')
            ->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_index_and_show_expose_owner_name(): void
    {
        config(['worlds.owners_enabled' => true]);
        Http::fake(['*internal/users/batch*' => Http::response(['data' => ['users' => [
            ['id' => 2, 'name' => 'Алиса', 'avatar_url' => 'https://cdn/a.png'],
        ]]])]);

        $world = World::factory()->public()->create(['owner_id' => 2]);

        $this->getJson('/api/v1/worlds')->assertOk()->assertJsonPath('data.0.owner.name', 'Алиса');

        $this->withHeaders($this->asUser(2))->getJson("/api/v1/worlds/{$world->id}")
            ->assertOk()
            ->assertJsonPath('data.owner.name', 'Алиса')
            ->assertJsonPath('data.owner.avatar_url', 'https://cdn/a.png');
    }

    public function test_owner_is_null_when_auth_unavailable(): void
    {
        config(['worlds.owners_enabled' => true]);
        Http::fake(['*internal/users/batch*' => Http::response(['message' => 'down'], 500)]);

        World::factory()->public()->create(['owner_id' => 2]);

        $this->getJson('/api/v1/worlds')->assertOk()->assertJsonPath('data.0.owner', null);
    }

    public function test_pagination_respects_per_page(): void
    {
        World::factory()->public()->count(5)->create(['owner_id' => 2]);
        $this->getJson('/api/v1/worlds?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5);
    }

    public function test_destroy_soft_deletes(): void
    {
        Http::fake(['*chats-count*' => Http::response(['data' => ['count' => 0]])]);

        $world = World::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}")->assertNoContent();

        $this->assertSoftDeleted('worlds', ['id' => $world->id]);
        $this->withHeaders($this->asUser(2))->getJson("/api/v1/worlds/{$world->id}")->assertNotFound();
    }

    public function test_destroy_with_chats_requires_force_and_cleans_them(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        Http::fake(['*chats-count*' => Http::response(['data' => ['count' => 2]])]);
        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'WORLD_HAS_CHATS')
            ->assertJsonPath('chats_count', 2);
        $this->assertNotSoftDeleted('worlds', ['id' => $world->id]);

        Http::fake([
            '*chats-count*' => Http::response(['data' => ['count' => 2]]),
            '*worlds/*/chats' => Http::response(['data' => ['deleted' => 2]]),
        ]);
        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}?force=1")->assertNoContent();

        $this->assertSoftDeleted('worlds', ['id' => $world->id]);
        Http::assertSent(fn ($request): bool => $request->method() === 'DELETE'
            && str_ends_with($request->url(), "/api/v1/internal/worlds/{$world->id}/chats"));
    }

    public function test_internal_destroy_removes_world_and_chats(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        Http::fake(['*worlds/*/chats' => Http::response(['data' => ['deleted' => 3]])]);

        $this->withHeaders(['X-Internal-Token' => 'test-internal-secret'])
            ->deleteJson("/api/v1/internal/worlds/{$world->id}")
            ->assertOk()
            ->assertJsonPath('data.chats_deleted', 3);

        $this->assertSoftDeleted('worlds', ['id' => $world->id]);
    }

    public function test_free_plan_world_limit_and_pro_unlimited(): void
    {
        World::factory()->count(3)->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))
            ->postJson('/api/v1/worlds', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('world');

        $this->withHeaders($this->asUser(2) + ['X-User-Plan' => 'pro'])
            ->postJson('/api/v1/worlds', $this->payload())
            ->assertCreated();
    }
}
