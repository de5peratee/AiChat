<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'kind' => ['sometimes', 'string', 'in:avatar'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $validated['file'];
        $user = $request->user();
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $path = sprintf('avatars/%d/%s.%s', (int) $user->id, (string) Str::uuid(), $ext);

        $disk = (string) config('filesystems.default', 'local');
        Storage::disk($disk)->put($path, $file->getContent(), 'public');
        $url = $this->publicUrl($disk, $path);

        return response()->json(['data' => ['url' => $url, 'path' => $path]], 201);
    }

    private function publicUrl(string $disk, string $path): string
    {
        try {
            $url = (string) Storage::disk($disk)->url($path);
            if (str_starts_with($url, 'http')) {
                return $url;
            }
        } catch (\Throwable) {
        }

        return rtrim((string) config('app.url', ''), '/').'/storage/'.$path;
    }
}
