<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Persona;
use App\Models\World;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class WorldMediaController extends Controller
{
    public function cover(Request $request, World $world): JsonResponse
    {
        $this->authorizeManage($request, $world);
        $url = $this->store($request, sprintf('covers/worlds/%d', $world->id));
        $world->cover_image_url = $url;
        $world->save();

        return response()->json(['data' => ['url' => $url]]);
    }

    public function personaAvatar(Request $request, World $world, Persona $persona): JsonResponse
    {
        $this->authorizeManage($request, $world);
        $this->ensureBelongs($world->id, (int) $persona->world_id);
        $url = $this->store($request, sprintf('covers/personas/%d', $persona->id));
        $persona->avatar_url = $url;
        $persona->save();

        return response()->json(['data' => ['url' => $url]]);
    }

    public function locationImage(Request $request, World $world, Location $location): JsonResponse
    {
        $this->authorizeManage($request, $world);
        $this->ensureBelongs($world->id, (int) $location->world_id);
        $url = $this->store($request, sprintf('covers/locations/%d', $location->id));
        $location->image_url = $url;
        $location->save();

        return response()->json(['data' => ['url' => $url]]);
    }

    private function store(Request $request, string $prefix): string
    {
        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        $ext = $this->safeExtension($file);
        $path = sprintf('%s/%s.%s', $prefix, (string) Str::uuid(), $ext);

        $disk = (string) config('filesystems.default', 'local');
        $disk = $disk === 's3' ? 's3' : 'public';
        Storage::disk($disk)->put($path, $file->getContent(), 'public');

        try {
            $url = (string) Storage::disk($disk)->url($path);
            if (str_starts_with($url, 'http')) {
                return $url;
            }
        } catch (\Throwable $e) {
            Log::debug('world.media_url_fallback', ['disk' => $disk, 'path' => $path, 'error' => $e->getMessage()]);
        }

        return rtrim((string) config('app.url', ''), '/').'/storage/'.$path;
    }

    private function safeExtension(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->guessExtension());

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
    }

    private function ensureBelongs(int $worldId, int $actualWorldId): void
    {
        abort_unless($worldId === $actualWorldId, 404);
    }

    private function authorizeManage(Request $request, World $world): void
    {
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $world)) {
            abort(403);
        }
    }
}
