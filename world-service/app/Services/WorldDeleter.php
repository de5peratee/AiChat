<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\World;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Удаление мира: при наличии чатов — 409, с force — чистим чаты
 * через chat-service (soft-delete), затем soft-delete мира и его шар.
 */
final class WorldDeleter
{
    /** Актуальное число чатов мира: спрашиваем chat-service, при недоступности — счётчик. */
    public function countChats(World $world): int
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(3)
                ->acceptJson()
                ->get($this->chatUrl()."/api/v1/internal/worlds/{$world->id}/chats-count");

            if ($response->successful()) {
                return (int) $response->json('data.count', (int) $world->chats_count);
            }
        } catch (Throwable $e) {
            Log::warning('world.chats_count_failed', ['world' => $world->id, 'error' => $e->getMessage()]);
        }

        return (int) $world->chats_count;
    }

    /** @return int сколько чатов удалено (идемпотентно) */
    public function deleteChats(int $worldId): int
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->timeout(10)
                ->acceptJson()
                ->delete($this->chatUrl()."/api/v1/internal/worlds/{$worldId}/chats");

            if ($response->successful()) {
                return (int) $response->json('data.deleted', 0);
            }

            throw new \RuntimeException('chat-service ответил '.$response->status());
        } catch (Throwable $e) {
            Log::warning('world.chats_delete_failed', ['world' => $worldId, 'error' => $e->getMessage()]);

            throw $e;
        }
    }

    /** @return array{deleted: bool, count: int} */
    public function delete(World $world, bool $force = false): array
    {
        $count = $this->countChats($world);

        if ($count > 0 && ! $force) {
            return ['deleted' => false, 'count' => $count];
        }

        if ($force && $count > 0) {
            $this->deleteChats((int) $world->id);
        }

        $world->shares()->delete();
        $world->delete();

        return ['deleted' => true, 'count' => $count];
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return ['X-Internal-Token' => (string) config('app.internal_secret')];
    }

    private function chatUrl(): string
    {
        return rtrim((string) config('services.chat_url'), '/');
    }
}
