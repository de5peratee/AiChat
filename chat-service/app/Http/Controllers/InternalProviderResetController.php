<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Services\AiProviderCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class InternalProviderResetController extends Controller
{
    public function __construct(private readonly AiProviderCatalog $catalog) {}

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'disabled_slug' => ['required', 'string', 'max:60'],
            'default_slug' => ['nullable', 'string', 'max:60'],
        ]);

        $disabled = $validated['disabled_slug'];
        $default = $validated['default_slug'] ?? $this->catalog->defaultSlug();

        $reset = 0;
        Chat::whereNotNull('settings')
            ->chunkById(500, function ($chats) use ($disabled, $default, &$reset): void {
                foreach ($chats as $chat) {
                    $settings = is_array($chat->settings) ? $chat->settings : [];
                    if (($settings['provider'] ?? null) === $disabled) {
                        // Выключенный провайдер переводим на актуальный дефолт (TICKET-050).
                        if ($default !== null && $default !== '') {
                            $settings['provider'] = $default;
                        } else {
                            unset($settings['provider']);
                        }
                        $chat->settings = $settings;
                        $chat->save();
                        $reset++;
                    }
                }
            });

        $this->catalog->forget();
        Log::info('chat.provider_reset_bulk', ['disabled' => $disabled, 'default' => $default, 'reset' => $reset]);

        return response()->json(['data' => ['reset' => $reset, 'default' => $default]]);
    }
}
