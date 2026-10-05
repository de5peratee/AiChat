<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // TICKET-002: общий API-лимит 60/мин (ключ — юзер, иначе IP), честный 429 с Retry-After.
        RateLimiter::for('api', function (Request $request): Limit {
            /** @var array{id: int}|null $user */
            $user = $request->attributes->get('gateway_user');

            return Limit::perMinute(60)
                ->by($user !== null ? 'user:'.$user['id'] : 'ip:'.$request->ip())
                ->response(fn (): JsonResponse => response()->json(
                    ['message' => 'Too many requests.'],
                    429,
                    ['Retry-After' => '60'],
                ));
        });

        // Отдельный лимит отправки сообщений 30/мин (см. RESEARCH.md §13: без скрытого троттлинга).
        RateLimiter::for('chat-send', function (Request $request): Limit {
            /** @var array{id: int}|null $user */
            $user = $request->attributes->get('gateway_user');

            return Limit::perMinute(30)
                ->by($user !== null ? 'user:'.$user['id'] : 'ip:'.$request->ip())
                ->response(fn (): JsonResponse => response()->json(
                    ['message' => 'Message rate limit exceeded.'],
                    429,
                    ['Retry-After' => '60'],
                ));
        });
    }
}
