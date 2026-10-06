<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Location;
use App\Models\World;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LocationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Тёмный лес',
            'description' => 'Стволы смыкаются, туман пахнет хвоей и железом.',
            'entry_condition' => 'Показывать, если герой вышел из таверны.',
            'is_start' => true,
        ], $overrides);
    }

    public function test_store_autogenerates_slug_with_collision_suffix(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $first = $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/locations", $this->payload());
        $second = $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/locations", $this->payload(['is_start' => false]));

        $first->assertCreated()->assertJsonPath('data.slug', 'temnyi-les');
        $second->assertCreated()->assertJsonPath('data.slug', 'temnyi-les-2');
    }

    public function test_manual_duplicate_slug_returns_422(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        Location::factory()->for($world)->create(['slug' => 'tainaia-tropa']);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/locations", $this->payload(['slug' => 'tainaia-tropa']))
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['slug']]);
    }

    public function test_update_with_null_slug_regenerates_from_name(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $location = Location::factory()->for($world)->create(['name' => 'Тёмный лес', 'slug' => 'temnyi-les']);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/locations/{$location->id}", ['name' => 'Светлый лес', 'slug' => null])
            ->assertOk()
            ->assertJsonPath('data.slug', 'svetlyi-les');
    }

    public function test_second_start_location_unsets_first(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $first = Location::factory()->for($world)->create(['is_start' => true, 'slug' => 'a']);
        $second = Location::factory()->for($world)->create(['is_start' => false, 'slug' => 'b']);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/locations/{$second->id}", ['is_start' => true])
            ->assertOk();

        $this->assertFalse($first->fresh()->is_start);
        $this->assertTrue($second->fresh()->is_start);
        $this->assertSame(1, $world->locations()->where('is_start', true)->count());
    }

    public function test_reorder_is_atomic_and_persists_order(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $a = Location::factory()->for($world)->create(['slug' => 'a', 'sort_order' => 1]);
        $b = Location::factory()->for($world)->create(['slug' => 'b', 'sort_order' => 2]);
        $c = Location::factory()->for($world)->create(['slug' => 'c', 'sort_order' => 3]);

        $response = $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/worlds/{$world->id}/locations/reorder", ['ordered_ids' => [$c->id, $a->id, $b->id]]);

        $response->assertOk();
        $this->assertSame([$c->id, $a->id, $b->id], collect($response->json('data'))->pluck('id')->all());
    }

    public function test_reorder_with_foreign_id_rolls_back(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $other = World::factory()->create(['owner_id' => 2]);
        $mine = Location::factory()->for($world)->create(['slug' => 'a', 'sort_order' => 1]);
        $foreign = Location::factory()->for($other)->create(['slug' => 'b', 'sort_order' => 1]);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/worlds/{$world->id}/locations/reorder", ['ordered_ids' => [$mine->id, $foreign->id]])
            ->assertUnprocessable();

        $this->assertSame(1, $mine->fresh()->sort_order);
    }

    public function test_stranger_cannot_reorder_or_create(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(9))
            ->patchJson("/api/v1/worlds/{$world->id}/locations/reorder", ['ordered_ids' => [1]])
            ->assertForbidden();
        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/locations", $this->payload())
            ->assertForbidden();
    }

    public function test_world_soft_delete_cascades_locations(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        Location::factory()->for($world)->create();

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}")->assertNoContent();

        $this->assertSoftDeleted('locations', ['world_id' => $world->id]);
    }

    public function test_public_world_locations_visible_to_guests(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);
        Location::factory()->for($world)->create();

        $this->getJson("/api/v1/worlds/{$world->id}/locations")->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_unique_slug_service_helper(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        Location::factory()->for($world)->create(['slug' => 'les']);

        $service = app(LocationService::class);
        $this->assertSame('les-2', $service->uniqueSlug($world->id, null, 'les'));
        $this->assertSame('custom', $service->uniqueSlug($world->id, 'Custom', 'x'));
    }
}
