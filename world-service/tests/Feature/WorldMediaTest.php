<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\World;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class WorldMediaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function asUser(int $id): array
    {
        return ['X-User-Id' => (string) $id, 'X-User-Is-Admin' => '0'];
    }

    private function fakePng(string $name): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        );
        $path = tempnam(sys_get_temp_dir(), 'png').'.png';
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_cover_extension_follows_mime_not_filename(): void
    {
        Storage::fake('public');
        $world = World::factory()->create(['owner_id' => 2]);

        $response = $this->withHeaders($this->asUser(2))
            ->post("/api/v1/worlds/{$world->id}/cover", [
                'file' => $this->fakePng('weird.xyz'),
            ], ['Accept' => 'application/json']);

        $response->assertOk();
        $path = (string) parse_url((string) $response->json('data.url'), PHP_URL_PATH);

        $this->assertStringEndsWith('.png', $path);
        $this->assertStringNotContainsString('.php', $path);
    }

    public function test_stranger_cannot_upload_cover(): void
    {
        Storage::fake('public');
        $world = World::factory()->create(['owner_id' => 2]);

        $this->withHeaders($this->asUser(99))
            ->post("/api/v1/worlds/{$world->id}/cover", [
                'file' => $this->fakePng('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();
    }
}
