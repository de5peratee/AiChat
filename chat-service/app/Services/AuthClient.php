<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** HTTP-клиент к auth-service: имя юзера и default user_persona для контекста. */
final class AuthClient
{
    /** @return array{id: int, name: string, persona_name: string|null}|null */
    public function user(int $userId): ?array
    {
        return Cache::remember("auth:user:{$userId}", 60, function () use ($userId): ?array {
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
                ];
            } catch (\Throwable $e) {
                Log::warning('chat.auth_user_failed', ['user' => $userId, 'error' => $e->getMessage()]);

                return null;
            }
        });
    }
}
