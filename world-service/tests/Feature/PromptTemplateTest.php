<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Persona;
use App\Models\PromptTemplate;
use App\Models\World;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PromptTemplateTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0', 'X-User-Plan' => 'pro'];
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Мой пресет',
            'system_prompt_body' => 'Ты ведёшь историю. Мир: {{world_lore}}. Персона: {{persona}}. Сцена: {{location}}.',
            'temperature' => 0.7,
            'top_p' => 0.9,
            'max_tokens' => 2048,
            'model' => 'gpt-4o-mini',
        ], $overrides);
    }

    public function test_index_lists_system_and_own_templates_only(): void
    {
        PromptTemplate::factory()->system()->create(['name' => 'Системный']);
        PromptTemplate::factory()->create(['owner_id' => 2, 'name' => 'Мой']);
        PromptTemplate::factory()->create(['owner_id' => 9, 'name' => 'Чужой']);

        $response = $this->withHeaders($this->asUser(2))->getJson('/api/v1/prompt-templates');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(['Системный', 'Мой'], array_column($response->json('data'), 'name'));
    }

    public function test_store_forces_own_non_system_template(): void
    {
        $response = $this->withHeaders($this->asUser(2))->postJson('/api/v1/prompt-templates', $this->payload([
            'is_system' => true,
            'owner_id' => 99,
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.owner_id', 2)
            ->assertJsonPath('data.is_system', false);
        $this->assertDatabaseHas('prompt_templates', ['owner_id' => 2, 'is_system' => false]);
        $this->assertDatabaseMissing('prompt_templates', ['is_system' => true, 'name' => 'Мой пресет']);
    }

    public function test_system_template_cannot_be_updated_or_deleted(): void
    {
        $system = PromptTemplate::factory()->system()->create();

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/prompt-templates/{$system->id}", ['name' => 'Взлом'])
            ->assertForbidden();
        $this->withHeaders($this->asUser(2))
            ->deleteJson("/api/v1/prompt-templates/{$system->id}")
            ->assertForbidden();
    }

    public function test_stranger_cannot_touch_own_template(): void
    {
        $own = PromptTemplate::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(9))
            ->patchJson("/api/v1/prompt-templates/{$own->id}", ['name' => 'Чужое'])
            ->assertForbidden();
        $this->withHeaders($this->asUser(9))
            ->deleteJson("/api/v1/prompt-templates/{$own->id}")
            ->assertForbidden();
    }

    public function test_owner_can_update_and_delete(): void
    {
        $own = PromptTemplate::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))
            ->patchJson("/api/v1/prompt-templates/{$own->id}", ['temperature' => 1.5])
            ->assertOk()->assertJsonPath('data.temperature', 1.5);

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/prompt-templates/{$own->id}")->assertNoContent();
    }

    public function test_validation_rejects_out_of_range_parameters(): void
    {
        $this->withHeaders($this->asUser(2))->postJson('/api/v1/prompt-templates', $this->payload([
            'temperature' => 5,
            'top_p' => 1.5,
            'max_tokens' => 100,
        ]))->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['temperature', 'top_p', 'max_tokens']]);
    }

    public function test_preview_renders_all_placeholders(): void
    {
        $template = PromptTemplate::factory()->system()->create([
            'system_prompt_body' => 'Мир: {{world_lore}} | Персона: {{persona}} | Сцена: {{location}} | Прошлое: {{history_summary}} | Свежее:
{{recent_history}}',
        ]);
        $world = World::factory()->create(['owner_id' => 2, 'description' => 'Лор мира', 'rules' => 'Правило №1']);
        $persona = Persona::factory()->for($world)->create([
            'name' => 'Рейн',
            'definition' => "Ты — Рейн.\n\nХарактер: дерзкий капитан.",
        ]);
        $location = Location::factory()->for($world)->create(['name' => 'Таверна', 'description' => 'Тёплый свет']);

        $response = $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$template->id}/preview",
            ['world_id' => $world->id, 'persona_id' => $persona->id, 'location_id' => $location->id]
        );

        $response->assertOk()->assertJsonPath('data.budget', 'ok');
        $rendered = $response->json('data.rendered_system_prompt');
        $this->assertStringContainsString('Лор мира', $rendered);
        $this->assertStringContainsString('Правило №1', $rendered);
        $this->assertStringContainsString('Рейн', $rendered);
        $this->assertStringContainsString('Таверна', $rendered);
        $this->assertStringContainsString('—', $rendered);
        $this->assertSame((int) ceil(mb_strlen($rendered) / 4), $response->json('data.estimated_tokens'));
    }

    public function test_preview_budget_zones(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $ok = PromptTemplate::factory()->system()->create();
        $warn = PromptTemplate::factory()->system()->create(['system_prompt_body' => str_repeat('слово ', 700)]);
        $over = PromptTemplate::factory()->system()->create(['system_prompt_body' => str_repeat('слово ', 1100)]);

        $check = fn (PromptTemplate $t) => $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$t->id}/preview",
            ['world_id' => $world->id]
        );

        $check($ok)->assertOk()->assertJsonPath('data.budget', 'ok');
        $check($warn)->assertOk()->assertJsonPath('data.budget', 'warn');
        $check($over)->assertOk()->assertJsonPath('data.budget', 'over');
    }

    public function test_preview_unknown_world_returns_404(): void
    {
        $template = PromptTemplate::factory()->system()->create();

        $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$template->id}/preview",
            ['world_id' => 999999]
        )->assertNotFound();
    }

    public function test_preview_foreign_private_world_forbidden(): void
    {
        $template = PromptTemplate::factory()->system()->create();
        $foreign = World::factory()->create(['owner_id' => 5, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$template->id}/preview",
            ['world_id' => $foreign->id]
        )->assertForbidden();
    }

    public function test_preview_hidden_public_world_forbidden(): void
    {
        $template = PromptTemplate::factory()->system()->create();
        $hidden = World::factory()->public()->create(['owner_id' => 5, 'is_hidden' => true]);

        $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$template->id}/preview",
            ['world_id' => $hidden->id]
        )->assertForbidden();
    }

    public function test_preview_persona_from_another_world_returns_422(): void
    {
        $template = PromptTemplate::factory()->system()->create();
        $world = World::factory()->create(['owner_id' => 2]);
        $other = World::factory()->create(['owner_id' => 2]);
        $foreignPersona = Persona::factory()->for($other)->create();

        $this->withHeaders($this->asUser(2))->postJson(
            "/api/v1/prompt-templates/{$template->id}/preview",
            ['world_id' => $world->id, 'persona_id' => $foreignPersona->id]
        )->assertUnprocessable()->assertJsonStructure(['errors' => ['persona_id']]);
    }

    public function test_seeder_creates_five_system_templates_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, PromptTemplate::where('is_system', true)->count());
        $this->assertDatabaseHas('prompt_templates', ['name' => 'Рассказчик-эпик', 'is_system' => true]);
        $this->assertDatabaseHas('prompt_templates', ['name' => 'Минималист', 'is_system' => true]);
    }

    public function test_custom_prompts_require_pro_plan(): void
    {
        $response = $this->withHeaders(['X-User-Id' => '2', 'X-User-Is-Admin' => '0', 'X-User-Plan' => 'free'])
            ->postJson('/api/v1/prompt-templates', $this->payload());

        $response->assertStatus(422)->assertJsonValidationErrors('plan');
    }
}
