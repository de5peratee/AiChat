<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\World;
use App\Services\PersonaFeedbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PersonaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    /**
     * Валидный PNG без зависимости от GD: UploadedFile::fake()->image() требует
     * расширение gd, которого может не быть в CLI-контейнере. Правило `image`
     * проходит через getimagesize (ядро PHP), ему достаточно настоящего PNG.
     */
    private function fakePng(string $name = 'avatar.png'): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        );
        $path = tempnam(sys_get_temp_dir(), 'png').'.png';
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Капитан Рейн',
            'tagline' => 'Дерзкий капитан небесного корабля',
            'personality' => 'Дерзит, но держит слово. Смеётся в лицо буре.',
            'speaking_style' => 'Отрывисто, с морскими ругательствами.',
            'backstory' => 'Потерял корабль в шторме.',
            'behavioral_rules' => 'Никогда не говорит за {{user}}.',
            'greetings' => ['Палуба скрипит. «Ты кто такой, {{user}}?»', 'Второй вариант сцены.'],
        ], $overrides);
    }

    public function test_nested_store_builds_definition_in_order(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $response = $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/personas", $this->payload());

        $response->assertCreated();
        $definition = $response->json('data.definition');
        $identityPos = strpos($definition, 'Капитан Рейн');
        $personalityPos = strpos($definition, 'Характер:');
        $voicePos = strpos($definition, 'Манера речи:');
        $rulesPos = strpos($definition, 'Правила поведения:');
        $this->assertNotFalse($identityPos);
        $this->assertTrue($identityPos < $personalityPos && $personalityPos < $voicePos && $voicePos < $rulesPos);
        $this->assertStringContainsString('{{user}}', $response->json('data.greetings.0'));
    }

    public function test_stranger_cannot_create_persona(): void
    {
        $world = World::factory()->create(['owner_id' => 2, 'visibility' => 'private']);

        $this->withHeaders($this->asUser(9))
            ->postJson("/api/v1/worlds/{$world->id}/personas", $this->payload())
            ->assertForbidden();
    }

    public function test_empty_greetings_falls_back_to_default(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $response = $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/personas", $this->payload(['greetings' => []]));

        $response->assertCreated()->assertJsonPath('data.greetings', [Persona::DEFAULT_GREETING]);
    }

    public function test_sixth_greeting_returns_422(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/personas", $this->payload([
                'greetings' => ['a', 'b', 'c', 'd', 'e', 'f'],
            ]))
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['greetings']]);
    }

    public function test_validation_rejects_long_tagline_and_description(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(2))
            ->postJson("/api/v1/worlds/{$world->id}/personas", $this->payload([
                'tagline' => str_repeat('x', 81),
                'description' => str_repeat('y', 501),
            ]))
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['tagline', 'description']]);
    }

    public function test_avatar_upload_stores_file_and_returns_url(): void
    {
        Storage::fake('public');
        $world = World::factory()->create(['owner_id' => 2]);

        $response = $this->withHeaders($this->asUser(2))
            ->post("/api/v1/worlds/{$world->id}/personas", $this->payload() + [
                'avatar_upload' => $this->fakePng('captain.png'),
            ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $url = $response->json('data.avatar_url');
        $this->assertStringContainsString('/storage/avatars/', $url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($url, PHP_URL_PATH)));
    }

    public function test_destroy_world_cascades_personas(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        Persona::factory()->for($world)->create();

        $this->withHeaders($this->asUser(2))->deleteJson("/api/v1/worlds/{$world->id}")->assertNoContent();

        $this->assertSoftDeleted('worlds', ['id' => $world->id]);
        $this->assertSoftDeleted('personas', ['world_id' => $world->id]);
    }

    public function test_feedback_returns_cached_aggregate_for_owner_only(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $persona = Persona::factory()->for($world)->create();
        PersonaFeedbackService::put($persona->id, [
            'likes' => 3,
            'dislikes' => 1,
            'rate_7d' => [['day' => '2026-10-04', 'likes' => 3, 'dislikes' => 1]],
            'top_liked_excerpt' => 'Туман сгущается…',
        ]);

        $this->withHeaders($this->asUser(2))
            ->getJson("/api/v1/worlds/{$world->id}/personas/{$persona->id}/feedback")
            ->assertOk()
            ->assertJsonPath('data.likes', 3)
            ->assertJsonPath('data.dislikes', 1)
            ->assertJsonPath('data.top_liked_excerpt', 'Туман сгущается…');

        $this->withHeaders($this->asUser(9))
            ->getJson("/api/v1/worlds/{$world->id}/personas/{$persona->id}/feedback")
            ->assertForbidden();
    }

    public function test_feedback_defaults_to_zeros(): void
    {
        $world = World::factory()->create(['owner_id' => 2]);
        $persona = Persona::factory()->for($world)->create();

        $this->withHeaders($this->asUser(2))
            ->getJson("/api/v1/worlds/{$world->id}/personas/{$persona->id}/feedback")
            ->assertOk()
            ->assertJsonPath('data.likes', 0);
    }

    public function test_public_personas_visible_to_guests(): void
    {
        $world = World::factory()->public()->create(['owner_id' => 2]);
        Persona::factory()->for($world)->create();

        $this->getJson("/api/v1/worlds/{$world->id}/personas")->assertOk()->assertJsonCount(1, 'data');
    }
}
