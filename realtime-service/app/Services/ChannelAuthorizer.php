<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Авторизация WebSocket-подписок (TICKET-004).
 * Fail-closed: любая недоступность downstream = запрет + лог.
 * Кэши: introspect 60с (как в gateway), membership 30с.
 */
final class ChannelAuthorizer
{
    /** @return array{id: int, is_admin: bool}|null */
    public function userFromToken(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            return Cache::remember('auth:token:'.hash('sha256', $token), 60, function () use ($token): ?array {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer '.$token,
                    'X-Internal-Token' => $this->secret(),
                ])->timeout(5)->get($this->authUrl().'/api/v1/internal/me');

                if (! $response->successful()) {
                    return null;
                }
                $user = $response->json('data.user');
                if (! is_array($user) || ! isset($user['id'])) {
                    return null;
                }

                return ['id' => (int) $user['id'], 'is_admin' => (bool) ($user['is_admin'] ?? false)];
            });
        } catch (\Throwable $e) {
            Log::warning('realtime.introspect_failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /** @param array{id: int, is_admin: bool} $user */
    public function canJoinChat(array $user, int $chatId): bool
    {
        try {
            return (bool) Cache::remember(
                "chat:members:{$chatId}:u{$user['id']}",
                30,
                function () use ($user, $chatId): bool {
                    // TODO TICKET-010/018: chat-service отдаёт GET /internal/chats/{id}/members
                    // {data:{members:[ids], world_owner_id}} — пока 404 → запрет.
                    $response = Http::withHeaders(['X-Internal-Token' => $this->secret()])
                        ->timeout(5)
                        ->get($this->chatUrl()."/api/v1/internal/chats/{$chatId}/members");

                    if (! $response->successful()) {
                        return false;
                    }
                    $members = $response->json('data.members', []);
                    $ownerId = $response->json('data.world_owner_id');

                    return in_array($user['id'], (array) $members, true)
                        || ($ownerId !== null && (int) $ownerId === $user['id']);
                }
            );
        } catch (\Throwable $e) {
            Log::warning('realtime.chat_members_failed', ['chat' => $chatId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** @param array{id: int, is_admin: bool} $user */
    public function canViewWorld(array $user, int $worldId): bool
    {
        try {
            return (bool) Cache::remember(
                "world:view:{$worldId}:u{$user['id']}",
                30,
                function () use ($user, $worldId): bool {
                    // TODO TICKET-005/018: world-service отдаёт GET /internal/worlds/{id}
                    // {data:{world:{visibility, owner_id}}} — пока 404 → запрет.
                    $response = Http::withHeaders(['X-Internal-Token' => $this->secret()])
                        ->timeout(5)
                        ->get($this->worldUrl()."/api/v1/internal/worlds/{$worldId}");

                    if (! $response->successful()) {
                        return false;
                    }
                    $world = $response->json('data.world', []);

                    return ($world['visibility'] ?? '') === 'public'
                        || (int) ($world['owner_id'] ?? 0) === $user['id'];
                }
            );
        } catch (\Throwable $e) {
            Log::warning('realtime.world_view_failed', ['world' => $worldId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function secret(): string
    {
        return (string) config('services.internal_secret');
    }

    private function authUrl(): string
    {
        return (string) config('services.auth_url');
    }

    private function chatUrl(): string
    {
        return (string) config('services.chat_url');
    }

    private function worldUrl(): string
    {
        return (string) config('services.world_url');
    }
}
