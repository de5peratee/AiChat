<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserPersona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UserPersonaTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_persona_becomes_default_automatically(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/me/personas', [
            'name' => 'Странник',
            'details' => 'Любопытный путешественник.',
        ]);

        $response->assertCreated()->assertJsonPath('data.is_default', true);
    }

    public function test_creating_second_default_unsets_first(): void
    {
        $user = User::factory()->create();
        $first = $user->personas()->create(['name' => 'A', 'details' => 'aaa', 'is_default' => true]);

        $this->actingAs($user)->postJson('/api/v1/me/personas', [
            'name' => 'Be',
            'details' => 'bbb',
            'is_default' => true,
        ])->assertCreated();

        $this->assertFalse($first->fresh()->is_default);
        $this->assertSame(1, $user->personas()->where('is_default', true)->count());
    }

    public function test_make_default_switches_flag(): void
    {
        $user = User::factory()->create();
        $first = $user->personas()->create(['name' => 'A', 'details' => 'aaa', 'is_default' => true]);
        $second = $user->personas()->create(['name' => 'B', 'details' => 'bbb']);

        $this->actingAs($user)->postJson("/api/v1/me/personas/{$second->id}/make-default")->assertOk();

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
    }

    public function test_deleting_default_promotes_oldest_remaining(): void
    {
        $user = User::factory()->create();
        $first = $user->personas()->create(['name' => 'A', 'details' => 'aaa', 'is_default' => true]);
        $second = $user->personas()->create(['name' => 'B', 'details' => 'bbb']);

        $this->actingAs($user)->deleteJson("/api/v1/me/personas/{$first->id}")->assertNoContent();

        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_personas_are_scoped_to_owner(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $persona = $owner->personas()->create(['name' => 'A', 'details' => 'aaa']);

        // Чужой ресурс неотличим от несуществующего
        $this->actingAs($stranger)->getJson('/api/v1/me/personas')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($stranger)->patchJson("/api/v1/me/personas/{$persona->id}", [
            'name' => 'Xy',
            'details' => 'xxx',
        ])->assertNotFound();
        $this->actingAs($stranger)->deleteJson("/api/v1/me/personas/{$persona->id}")->assertNotFound();
    }

    public function test_persona_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/me/personas', [
            'name' => 'A',
            'details' => '',
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['details']]);
    }

    public function test_index_lists_personas(): void
    {
        $user = User::factory()->create();
        UserPersona::factory()->for($user)->count(2)->create();

        $this->actingAs($user)->getJson('/api/v1/me/personas')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
