<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'kind' => ['sometimes', 'string', 'in:avatar,cover,persona,location'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        $user = $request->user();
        $ext = $this->safeExtension($file);
        $kind = $validated['kind'] ?? 'avatar';
        $prefix = $kind === 'avatar' ? sprintf('avatars/%d', (int) $user->id) : sprintf('covers/%s/%d', $kind, (int) $user->id);
        $path = sprintf('%s/%s.%s', $prefix, (string) Str::uuid(), $ext);

        $disk = (string) config('filesystems.default', 'local');
        $disk = $disk === 's3' ? 's3' : 'public';
        Storage::disk($disk)->put($path, $file->getContent(), 'public');
        $url = $this->publicUrl($disk, $path);

        return response()->json(['data' => ['url' => $url, 'path' => $path]], 201);
    }

    private function safeExtension(UploadedFile $file): string
    {
        $ext = strtolower((string) $file->guessExtension());

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
    }

    private function publicUrl(string $disk, string $path): string
    {
        try {
            $url = (string) Storage::disk($disk)->url($path);
            if (str_starts_with($url, 'http')) {
                return $url;
            }
        } catch (\Throwable $e) {
            Log::debug('media.url_fallback', ['disk' => $disk, 'path' => $path, 'error' => $e->getMessage()]);
        }

        return rtrim((string) config('app.url', ''), '/').'/storage/'.$path;
    }
}
