<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function fakePng(string $name): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        );
        $path = tempnam(sys_get_temp_dir(), 'png').'.png';
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_upload_extension_follows_mime_not_filename(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/media', [
            'file' => $this->fakePng('weird.xyz'),
            'kind' => 'avatar',
        ]);

        $response->assertCreated();
        $path = (string) $response->json('data.path');

        $this->assertStringEndsWith('.png', $path);
        $this->assertStringNotContainsString('.php', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_rejects_non_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/media', [
            'file' => UploadedFile::fake()->create('payload.php', 1, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['file']]);
    }
}
