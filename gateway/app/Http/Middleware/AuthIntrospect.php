<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Проверка Bearer через auth-service GET /internal/me, результат — в кэше 30с
 * Успех: в атрибуты запроса кладётся gateway_user {id, is_admin}, контроллер
 * пробрасывает их downstream как X-User-Id / X-User-Is-Admin.
 */
final class AuthIntrospect
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = $this->introspect($token);
        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('gateway_user', $user);

        return $next($request);
    }

    /** @return array{id: int, is_admin: bool, plan: string}|null */
    private function introspect(string $token): ?array
    {
        $cacheKey = 'auth:token:'.hash('sha256', $token);

        try {
            return Cache::remember($cacheKey, 30, function () use ($token): ?array {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer '.$token,
                    'X-Internal-Token' => (string) config('services.internal_secret'),
                    'X-Request-Id' => (string) request()->header('X-Request-Id', ''),
                ])->timeout(5)->get(config('services.auth_url').'/api/v1/internal/me');

                if (! $response->successful()) {
                    return null;
                }

                $user = $response->json('data.user');
                if (! is_array($user) || ! isset($user['id'])) {
                    return null;
                }

                return [
                    'id' => (int) $user['id'],
                    'is_admin' => (bool) ($user['is_admin'] ?? false),
                    'plan' => (string) ($user['plan'] ?? 'free'),
                ];
            });
        } catch (\Throwable $e) {
            Log::warning('gateway.introspect_failed', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
