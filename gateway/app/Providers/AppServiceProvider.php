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
        // TICKET-002/038: общий API-лимит. Аутентифицированный пользователь делает много
        // фоновых запросов (стриминг, polling операций, realtime-обновления), поэтому лимит
        // щедрый (300/мин); анонимный IP — 60/мин. Честный 429 с Retry-After.
        RateLimiter::for('api', function (Request $request): Limit {
            /** @var array{id: int}|null $user */
            $user = $request->attributes->get('gateway_user');

            return Limit::perMinute($user !== null ? 300 : 60)
                ->by($user !== null ? 'user:'.$user['id'] : 'ip:'.$request->ip())
                ->response(fn (): JsonResponse => response()->json(
                    [
                        'message' => 'Слишком много запросов. Подождите минуту и повторите.',
                        'code' => 'RATE_LIMITED',
                    ],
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
                    [
                        'message' => 'Слишком много сообщений подряд. Подождите минуту.',
                        'code' => 'MESSAGE_RATE_LIMITED',
                    ],
                    429,
                    ['Retry-After' => '60'],
                ));
        });
    }
}
