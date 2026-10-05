<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Авторизация приватных WebSocket-каналов для Reverb (TICKET-018).
 * Проверка доступа — через chat-service/world-service (кэш 30с, fail-closed),
 * ответ — pusher-формат подписи (клиент Reverb/Pusher).
 */
final class BroadcastAuthController extends Controller
{
    private const CACHE_TTL = 30;

    public function auth(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'socket_id' => ['required', 'string', 'max:50', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string', 'max:200', 'regex:/^private-(chat|world)\.\d+$/'],
        ]);

        /** @var array{id: int, is_admin: bool} $user */
        $user = $request->attributes->get('gateway_user');

        [$type, $id] = $this->parseChannel($validated['channel_name']);
        $allowed = $type === 'chat'
            ? $this->canJoinChat($user['id'], $id)
            : $this->canViewWorld($user['id'], $id);

        if (! $allowed) {
            abort(403, 'Forbidden channel.');
        }

        $signature = hash_hmac(
            'sha256',
            $validated['socket_id'].':'.$validated['channel_name'],
            (string) config('services.reverb_app_secret'),
        );

        return response()->json([
            'auth' => config('services.reverb_app_key').':'.$signature,
        ]);
    }

    /** @return array{0: string, 1: int} */
    private function parseChannel(string $channel): array
    {
        $parts = explode('.', $channel, 2);

        return [substr($parts[0], strlen('private-')), (int) $parts[1]];
    }

    private function canJoinChat(int $userId, int $chatId): bool
    {
        return (bool) Cache::remember("gateway:bcast:chat:{$chatId}:u{$userId}", self::CACHE_TTL, function () use ($userId, $chatId): bool {
            try {
                $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                    ->timeout(3)
                    ->get(rtrim((string) config('services.chat_url'), '/')."/api/v1/internal/chats/{$chatId}/members");
                if (! $response->successful()) {
                    return false;
                }
                $members = (array) $response->json('data.members', []);

                return in_array($userId, array_map(intval(...), $members), true)
                    || (int) $response->json('data.world_owner_id') === $userId;
            } catch (\Throwable $e) {
                Log::warning('gateway.bcast_chat_failed', ['chat' => $chatId, 'error' => $e->getMessage()]);

                return false;
            }
        });
    }

    private function canViewWorld(int $userId, int $worldId): bool
    {
        return (bool) Cache::remember("gateway:bcast:world:{$worldId}:u{$userId}", self::CACHE_TTL, function () use ($userId, $worldId): bool {
            try {
                $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                    ->timeout(3)
                    ->get(rtrim((string) config('services.world_url'), '/')."/api/v1/internal/worlds/{$worldId}");
                if (! $response->successful()) {
                    return false;
                }

                return $response->json('data.world.visibility') === 'public'
                    || (int) $response->json('data.world.owner_id') === $userId;
            } catch (\Throwable $e) {
                Log::warning('gateway.bcast_world_failed', ['world' => $worldId, 'error' => $e->getMessage()]);

                return false;
            }
        });
    }
}
