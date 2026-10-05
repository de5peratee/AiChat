<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\World;
use App\Models\WorldLoreEntry;
use App\Services\LoreInjector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LoreTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    private function injector(): LoreInjector
    {
        return app(LoreInjector::class);
    }

    public function test_crud_lore_entries(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $created = $this->withHeaders($this->asUser(2))->postJson("/api/v1/worlds/{$world->id}/lore", [
            'title' => 'История таверны',
            'content' => 'В подвале таверны гудит древний сервер.',
            'keywords' => ['таверна', 'эль'],
            'priority' => 5,
        ]);

        $created->assertCreated()->assertJsonPath('data.priority', 5);
        $id = $created->json('data.id');

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/lore/{$id}", ['enabled' => false])
            ->assertOk()->assertJsonPath('data.enabled', false);

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/lore/{$id}")->assertNoContent();
        $this->assertSoftDeleted('world_lore_entries', ['id' => $id]);
    }

    public function test_stranger_cannot_manage_lore(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);
        $entry = WorldLoreEntry::factory()->for($world)->create();

        $this->withHeaders($this->asUser(9))->postJson("/api/v1/worlds/{$world->id}/lore", [
            'title' => 'Взлом',
            'content' => 'x',
            'keywords' => ['взлом'],
        ])->assertForbidden();
        $this->withHeaders($this->asUser(9))
            ->patchJson("/api/v1/lore/{$entry->id}", ['enabled' => false])
            ->assertForbidden();
    }

    public function test_keyword_match_returns_entry(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        WorldLoreEntry::factory()->for($world)->create(['keywords' => ['таверна'], 'priority' => 1]);

        $result = $this->injector()->forWorld($world->id, ['На площади стоит таверна, ищу эль']);

        $this->assertCount(1, $result['entries']);
        $this->assertSame('История таверны', $result['entries'][0]['title']);
    }

    public function test_keyword_match_is_case_insensitive_and_scans_last_six_messages(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        WorldLoreEntry::factory()->for($world)->create(['keywords' => ['таверна']]);

        $old = array_fill(0, 6, 'ничего интересного');
        array_unshift($old, 'Я захожу в ТАВЕРНУ'); // 7-е с конца — вне scan depth

        $this->assertSame([], $this->injector()->forWorld($world->id, $old)['entries']);
        $this->assertCount(1, $this->injector()->forWorld($world->id, [...array_slice($old, 1), 'снова таверна'])['entries']);
    }

    public function test_disabled_entry_is_ignored(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        WorldLoreEntry::factory()->for($world)->create(['keywords' => ['таверна'], 'enabled' => false]);

        $this->assertSame([], $this->injector()->forWorld($world->id, ['таверна'])['entries']);
    }

    public function test_always_on_entries_included_without_keyword_match(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        WorldLoreEntry::factory()->for($world)->create([
            'title' => 'Магия требует слов',
            'keywords' => ['заклинание'],
            'always_on' => true,
        ]);

        $result = $this->injector()->forWorld($world->id, ['просто иду по дороге']);

        $this->assertCount(1, $result['entries']);
        $this->assertSame('Магия требует слов', $result['entries'][0]['title']);
    }

    public function test_zero_probability_never_included(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        WorldLoreEntry::factory()->for($world)->create(['keywords' => ['таверна'], 'probability' => 0.0]);

        for ($i = 0; $i < 5; $i++) {
            $this->assertSame([], $this->injector()->forWorld($world->id, ['таверна'])['entries']);
        }
    }

    public function test_max_three_entries_by_priority(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        foreach ([1, 2, 3, 4] as $priority) {
            WorldLoreEntry::factory()->for($world)->create([
                'title' => "Запись {$priority}",
                'keywords' => ['лес'],
                'priority' => $priority,
            ]);
        }

        $result = $this->injector()->forWorld($world->id, ['лес шумит']);

        $this->assertCount(3, $result['entries']);
        $this->assertSame(['Запись 4', 'Запись 3', 'Запись 2'], array_column($result['entries'], 'title'));
    }

    public function test_token_budget_is_respected(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        // 800-токенный бюджет = ~3200 символов: запись на 4000 символов не влезает и пропускается
        WorldLoreEntry::factory()->for($world)->create([
            'title' => 'Огромная', 'keywords' => ['лес'], 'priority' => 2, 'content' => str_repeat('а', 4000),
        ]);
        WorldLoreEntry::factory()->for($world)->create([
            'title' => 'Малая', 'keywords' => ['лес'], 'priority' => 1, 'content' => 'Коротко.',
        ]);

        $result = $this->injector()->forWorld($world->id, ['лес']);

        $this->assertCount(1, $result['entries']);
        $this->assertSame('Малая', $result['entries'][0]['title']);
        $this->assertLessThanOrEqual(LoreInjector::TOKEN_BUDGET, $result['tokens']);
    }
}
