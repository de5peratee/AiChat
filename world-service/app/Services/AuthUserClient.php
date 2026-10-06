<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Батч-резолв авторов мира из auth-service (world_db имён не хранит).
 * Кеш 60 c на пользователя; недоступность auth не ломает каталог — вернётся пусто.
 */
final class AuthUserClient
{
    private const TTL = 60;

    /**
     * @param  list<int>  $ids
     * @return array<int, array{id: int, name: string, avatar_url: string|null}>
     */
    public function owners(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $resolved = [];
        $missing = [];
        foreach ($ids as $id) {
            $cached = Cache::get($this->key($id));
            if (is_array($cached)) {
                $resolved[$id] = $cached;
            } else {
                $missing[] = $id;
            }
        }

        if ($missing !== []) {
            foreach ($this->fetch($missing) as $owner) {
                $resolved[(int) $owner['id']] = $owner;
                Cache::put($this->key((int) $owner['id']), $owner, self::TTL);
            }
        }

        return $resolved;
    }

    private function key(int $id): string
    {
        return "auth:owner:{$id}";
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, name: string, avatar_url: string|null}>
     */
    private function fetch(array $ids): array
    {
        try {
            $response = Http::withHeaders(['X-Internal-Token' => (string) config('app.internal_secret')])
                ->timeout(5)
                ->retry(1, 100, throw: false)
                ->post(rtrim((string) config('services.auth_url'), '/').'/api/v1/internal/users/batch', ['ids' => $ids]);

            if (! $response->successful()) {
                return [];
            }

            return array_map(
                static fn (array $user): array => [
                    'id' => (int) $user['id'],
                    'name' => (string) $user['name'],
                    'avatar_url' => $user['avatar_url'] ?? null,
                ],
                (array) $response->json('data.users', [])
            );
        } catch (\Throwable $e) {
            Log::warning('world.auth_users_failed', ['count' => count($ids), 'error' => $e->getMessage()]);

            return [];
        }
    }
}
