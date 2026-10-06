<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Persona;
use App\Models\World;
use App\Models\WorldLoreEntry;
use App\Models\WorldShare;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WorldShareTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    public function test_owner_creates_share_with_url(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $response = $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/share", ['permission' => 'fork']);

        $response->assertCreated()
            ->assertJsonPath('data.permission', 'fork');
        $token = $response->json('data.token');
        $this->assertSame(32, strlen($token));
        $this->assertStringContainsString("/s/{$token}", $response->json('data.url'));
    }

    public function test_stranger_cannot_create_share(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'public']);

        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/share")
            ->assertForbidden();
    }

    public function test_share_expiry_validation_rejects_past_date(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/share", ['expires_at' => now()->subDay()->toIso8601String()])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['expires_at']]);
    }

    public function test_public_share_endpoint_returns_pitch_without_kitchen(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);
        Persona::factory()->for($world)->create([
            'description' => 'Питч',
            'definition' => 'СЕКРЕТНАЯ КУХНЯ',
            'backstory' => 'СЕКРЕТ',
            'greetings' => ['СЕКРЕТНОЕ приветствие'],
            'dialogue_examples' => [['role' => 'user', 'content' => 'СЕКРЕТ']],
        ]);
        $location = Location::factory()->for($world)->create(['is_start' => true]);
        $share = WorldShare::factory()->for($world)->create();

        $response = $this->getJson("/api/v1/s/{$share->share_token}");

        $response->assertOk()
            ->assertJsonPath('data.title', $world->title)
            ->assertJsonPath('data.personas.0.description', 'Питч')
            ->assertJsonPath('data.locations.0.id', $location->id);
        $json = $response->getContent();
        $this->assertStringNotContainsString('СЕКРЕТНАЯ КУХНЯ', $json);
        $this->assertStringNotContainsString('СЕКРЕТНОЕ приветствие', $json);
        $this->assertStringNotContainsString('owner_id', $json);
    }

    public function test_hidden_world_share_returns_404(): void
    {
        $world = World::factory()->public()->create(['is_hidden' => true]);
        $share = WorldShare::factory()->for($world)->create();

        $this->getJson("/api/v1/s/{$share->share_token}")->assertNotFound();
    }

    public function test_hidden_persona_absent_from_public_share(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);
        $visible = Persona::factory()->for($world)->create(['is_hidden' => false]);
        $hidden = Persona::factory()->for($world)->create(['is_hidden' => true]);
        $share = WorldShare::factory()->for($world)->create();

        $response = $this->getJson("/api/v1/s/{$share->share_token}")->assertOk();
        $ids = array_map(static fn (array $p): int => (int) $p['id'], (array) $response->json('data.personas'));

        $this->assertContains($visible->id, $ids);
        $this->assertNotContains($hidden->id, $ids);
    }

    public function test_expired_share_returns_410(): void
    {
        $world = World::factory()->public()->create();
        $share = WorldShare::factory()->for($world)->expired()->create();

        $this->getJson("/api/v1/s/{$share->share_token}")->assertGone();
    }

    public function test_revoked_share_returns_404(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $this->withHeaders($this->asUser(2))->postJson("/api/v1/worlds/{$world->id}/share")->assertCreated();
        $token = WorldShare::where('world_id', $world->id)->value('share_token');

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}/share")->assertNoContent();

        $this->getJson("/api/v1/s/{$token}")->assertNotFound();
    }

    public function test_fork_public_world_copies_everything(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2, 'tags' => ['space-opera']]);
        Persona::factory()->for($world)->count(2)->create();
        Location::factory()->for($world)->create(['slug' => 'start', 'is_start' => true, 'sort_order' => 1]);
        Location::factory()->for($world)->create(['slug' => 'second', 'is_start' => false, 'sort_order' => 2]);
        WorldLoreEntry::factory()->for($world)->create();

        $response = $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/fork");

        $response->assertCreated()
            ->assertJsonPath('data.owner_id', 9)
            ->assertJsonPath('data.visibility', 'private')
            ->assertJsonPath('data.title', 'Копия: '.$world->title);

        $copy = World::findOrFail($response->json('data.id'));
        $this->assertSame(2, $copy->personas()->count());
        $this->assertSame(2, $copy->locations()->count());
        $this->assertSame(1, $copy->loreEntries()->count());
        $this->assertTrue($copy->locations()->where('slug', 'start')->first()->is_start);
        $this->assertSame(1, $copy->locations()->where('is_start', true)->count());
        $this->assertSame('space-opera', $copy->tags[0]);
    }

    public function test_fork_private_world_without_token_is_forbidden(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/fork")
            ->assertForbidden();
    }

    public function test_fork_private_world_with_fork_share_token_allowed(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);
        $share = WorldShare::factory()->for($world)->fork()->create();

        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/fork", ['share_token' => $share->share_token])
            ->assertCreated();
    }

    public function test_view_share_token_cannot_fork(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);
        $share = WorldShare::factory()->for($world)->create(['permission' => 'view']);

        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/fork", ['share_token' => $share->share_token])
            ->assertForbidden();
    }

    public function test_owner_can_fork_own_private_world(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/fork")
            ->assertCreated();
    }
}
