<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Persona;
use App\Models\PromptTemplate;
use App\Models\World;
use App\Models\WorldLoreEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class InternalWorldApiTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function internal(): array
    {
        return ['X-Internal-Token' => 'test-internal-secret'];
    }

    public function test_requires_internal_token(): void
    {
        $world = World::factory()->create();

        $this->getJson("/api/v1/internal/worlds/{$world->id}")->assertForbidden();
        $this->getJson("/api/v1/internal/worlds/{$world->id}", ['X-Internal-Token' => 'wrong'])->assertForbidden();
    }

    public function test_show_returns_world_and_start_location(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $start = Location::factory()->for($world)->create(['is_start' => true, 'slug' => 'start']);

        $response = $this->withHeaders($this->internal())->getJson("/api/v1/internal/worlds/{$world->id}");

        $response->assertOk()
            ->assertJsonPath('data.world.owner_id', 2)
            ->assertJsonPath('data.start_location.id', $start->id);
    }

    public function test_persona_returns_definition_and_greetings(): void
    {
        $world = World::factory()->create();
        $persona = Persona::factory()->for($world)->create(['greetings' => ['Сцена один']]);

        $this->withHeaders($this->internal())
            ->getJson("/api/v1/internal/worlds/{$world->id}/personas/{$persona->id}")
            ->assertOk()
            ->assertJsonPath('data.persona.greetings.0', 'Сцена один');
    }

    public function test_persona_of_another_world_is_404(): void
    {
        $world = World::factory()->create();
        $other = World::factory()->create();
        $persona = Persona::factory()->for($other)->create();

        $this->withHeaders($this->internal())
            ->getJson("/api/v1/internal/worlds/{$world->id}/personas/{$persona->id}")
            ->assertNotFound();
    }

    public function test_template_visibility_scoped_to_user(): void
    {
        $system = PromptTemplate::factory()->system()->create();
        $own = PromptTemplate::factory()->create(['owner_id' => 2]);
        $foreign = PromptTemplate::factory()->create(['owner_id' => 9]);

        $this->withHeaders($this->internal())
            ->getJson("/api/v1/internal/prompt-templates/{$system->id}?user_id=2")->assertOk();
        $this->withHeaders($this->internal())
            ->getJson("/api/v1/internal/prompt-templates/{$own->id}?user_id=2")->assertOk();
        $this->withHeaders($this->internal())
            ->getJson("/api/v1/internal/prompt-templates/{$foreign->id}?user_id=2")->assertNotFound();
    }

    public function test_lore_matches_uses_lore_injector(): void
    {
        $world = World::factory()->create();
        WorldLoreEntry::factory()->for($world)->create(['keywords' => ['таверна']]);

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/lore-matches", [
                'recent_messages' => ['Иду в таверна за элем'],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.entries');
    }

    public function test_chats_count_increments_and_decrements(): void
    {
        $world = World::factory()->create(['chats_count' => 5]);

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/chats-count", ['delta' => 1])
            ->assertOk()->assertJsonPath('data.chats_count', 6);

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/chats-count", ['delta' => -1])
            ->assertOk()->assertJsonPath('data.chats_count', 5);
    }

    public function test_chats_count_never_goes_negative(): void
    {
        $world = World::factory()->create(['chats_count' => 0]);

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/chats-count", ['delta' => -1])
            ->assertOk()->assertJsonPath('data.chats_count', 0);
    }

    public function test_hidden_world_is_removed_from_public_listing_but_visible_to_owner(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/hidden", ['hidden' => true])
            ->assertOk()->assertJsonPath('data.is_hidden', true);

        // Гость не видит скрытый мир, владелец видит
        $this->getJson('/api/v1/worlds')->assertOk()->assertJsonCount(0, 'data');
        $this->withHeaders(['X-User-Id' => '2', 'X-User-Is-Admin' => '0'])
            ->getJson('/api/v1/worlds')->assertOk()->assertJsonCount(1, 'data');
        $this->flushHeaders(); // withHeaders липнет к следующему запросу
        $this->getJson("/api/v1/worlds/{$world->id}")->assertNotFound();

        // Возврат
        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/worlds/{$world->id}/hidden", ['hidden' => false])->assertOk();
        Cache::flush(); // публичный каталог кэшируется 60с
        $this->getJson('/api/v1/worlds')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_catalog_cache_clear_requires_token_and_reports_count(): void
    {
        $this->postJson('/api/v1/internal/cache/worlds/clear')->assertForbidden();

        $this->withHeaders($this->internal())
            ->postJson('/api/v1/internal/cache/worlds/clear')
            ->assertOk()
            ->assertJsonStructure(['data' => ['cleared']]);
    }

    public function test_hidden_persona_is_excluded_for_guests(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);
        $persona = Persona::factory()->for($world)->create();

        $this->withHeaders($this->internal())
            ->postJson("/api/v1/internal/personas/{$persona->id}/hidden", ['hidden' => true])
            ->assertOk()->assertJsonPath('data.is_hidden', true);

        $this->getJson("/api/v1/worlds/{$world->id}/personas")->assertOk()->assertJsonCount(0, 'data');
        $this->withHeaders(['X-User-Id' => '2', 'X-User-Is-Admin' => '0'])
            ->getJson("/api/v1/worlds/{$world->id}/personas")->assertOk()->assertJsonCount(1, 'data');
    }
}
