<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP-клиент к world-service (внутренние ручки, X-Internal-Token).
 * Ответы стабильных сущностей кэшируются 60с — чаты читают мир/персону много раз.
 */
final class WorldClient
{
    private const CACHE_TTL = 60;

    /** @return array<string, mixed>|null Мир + вложенная start_location (для создания чата) */
    public function world(int $worldId): ?array
    {
        return Cache::remember("world:{$worldId}", self::CACHE_TTL, function () use ($worldId): ?array {
            $payload = $this->get("/api/v1/internal/worlds/{$worldId}");
            $world = $payload['data']['world'] ?? null;
            if (! is_array($world)) {
                return null;
            }
            $world['start_location'] = $payload['data']['start_location'] ?? null;

            return $world;
        });
    }

    public function forgetWorld(int $worldId, ?int $personaId = null): void
    {
        Cache::forget("world:{$worldId}");
        Cache::forget("world:{$worldId}:locations");
        if ($personaId !== null) {
            Cache::forget("world:{$worldId}:persona:{$personaId}");
        }
    }

    /** @return array<string, mixed>|null */
    public function persona(int $worldId, int $personaId): ?array
    {
        return Cache::remember("world:{$worldId}:persona:{$personaId}", self::CACHE_TTL, function () use ($worldId, $personaId): ?array {
            $payload = $this->get("/api/v1/internal/worlds/{$worldId}/personas/{$personaId}");

            return $payload === null ? null : $payload['data']['persona'];
        });
    }

    /** @return array<string, mixed>|null */
    public function template(int $templateId, int $userId): ?array
    {
        return Cache::remember("template:{$templateId}:user:{$userId}", self::CACHE_TTL, function () use ($templateId, $userId): ?array {
            $payload = $this->get("/api/v1/internal/prompt-templates/{$templateId}", ['user_id' => $userId]);

            return $payload === null ? null : $payload['data']['template'];
        });
    }

    /** @return array<int, array<string, mixed>> */
    public function locations(int $worldId): array
    {
        return Cache::remember("world:{$worldId}:locations", self::CACHE_TTL, function () use ($worldId): array {
            $payload = $this->get("/api/v1/internal/worlds/{$worldId}/locations");

            return $payload['data']['locations'] ?? [];
        });
    }

    /** @param array<int, string> $recentMessages
     *  @return array{entries: array, tokens: int} */
    public function loreMatches(int $worldId, array $recentMessages): array
    {
        try {
            $response = $this->request()->post(
                $this->base()."/api/v1/internal/worlds/{$worldId}/lore-matches",
                ['recent_messages' => array_values($recentMessages)]
            );
            if (! $response->successful()) {
                return ['entries' => [], 'tokens' => 0];
            }

            return [
                'entries' => $response->json('data.entries', []),
                'tokens' => (int) $response->json('data.tokens', 0),
            ];
        } catch (\Throwable $e) {
            Log::warning('chat.world_lore_failed', ['world' => $worldId, 'error' => $e->getMessage()]);

            return ['entries' => [], 'tokens' => 0];
        }
    }

    public function chatsCount(int $worldId, int $delta): void
    {
        try {
            $this->request()->post($this->base()."/api/v1/internal/worlds/{$worldId}/chats-count", ['delta' => $delta]);
            $this->forgetWorld($worldId);
        } catch (\Throwable $e) {
            Log::warning('chat.chats_count_failed', ['world' => $worldId, 'error' => $e->getMessage()]);
        }
    }

    /** Скрытие мира по жалобам (TICKET-023). */
    public function setWorldHidden(int $worldId, bool $hidden): bool
    {
        return $this->postOk("/api/v1/internal/worlds/{$worldId}/hidden", ['hidden' => $hidden], "world:{$worldId}");
    }

    /** Скрытие персоны по жалобам (TICKET-023). */
    public function setPersonaHidden(int $personaId, bool $hidden): bool
    {
        return $this->postOk("/api/v1/internal/personas/{$personaId}/hidden", ['hidden' => $hidden], "persona:{$personaId}");
    }

    /** @param array<string, mixed> $payload */
    private function postOk(string $path, array $payload, string $logRef): bool
    {
        try {
            $response = $this->request()->post($this->base().$path, $payload);
            if (! $response->successful()) {
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('chat.world_post_failed', ['ref' => $logRef, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** @param array<string, mixed> $query
     *  @return array<string, mixed>|null */
    private function get(string $path, array $query = []): ?array
    {
        try {
            $response = $this->request()->retry(1, 100, throw: false)->get($this->base().$path, $query);
            if (! $response->successful()) {
                return null;
            }

            return (array) $response->json();
        } catch (\Throwable $e) {
            Log::warning('chat.world_request_failed', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function request(): PendingRequest
    {
        return Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])->timeout(5);
    }

    private function base(): string
    {
        return rtrim((string) config('services.world_url'), '/');
    }
}
