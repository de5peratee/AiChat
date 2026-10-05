<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** HTTP-клиент к auth-service: имя/план/возраст юзера и default user_persona. */
final class AuthClient
{
    private const TTL = 60;

    /**
     * @param  bool  $fresh  игнорировать кэш (возраст мог быть подтверждён только что)
     * @return array{id: int, name: string, persona_name: string|null, plan: string, age_confirmed: bool}|null
     */
    public function user(int $userId, bool $fresh = false): ?array
    {
        $key = "auth:user:{$userId}";
        if (! $fresh) {
            /** @var array|null $cached */
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $user = $this->fetch($userId);
        if ($user !== null) {
            Cache::put($key, $user, self::TTL);
        }

        return $user;
    }

    public function forget(int $userId): void
    {
        Cache::forget("auth:user:{$userId}");
    }

    /** @return array{id: int, name: string, persona_name: string|null, plan: string, age_confirmed: bool, entitlements: array<string, mixed>|null}|null */
    private function fetch(int $userId): ?array
    {
        try {
            $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                ->timeout(5)
                ->retry(1, 100, throw: false)
                ->get(rtrim((string) config('services.auth_url'), '/')."/api/v1/internal/users/{$userId}");
            if (! $response->successful()) {
                return null;
            }

            return [
                'id' => (int) $response->json('data.user.id'),
                'name' => (string) $response->json('data.user.name'),
                'persona_name' => $response->json('data.persona.name'),
                'plan' => (string) ($response->json('data.user.plan') ?? 'free'),
                'age_confirmed' => (bool) $response->json('data.user.age_confirmed', false),
                'entitlements' => is_array($response->json('data.user.entitlements'))
                    ? $response->json('data.user.entitlements')
                    : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('chat.auth_user_failed', ['user' => $userId, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
