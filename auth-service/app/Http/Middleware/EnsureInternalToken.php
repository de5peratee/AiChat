<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Внутренние ручки (/internal/*) — только для сервисов за INTERNAL_SECRET. */
final class EnsureInternalToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('app.internal_secret', '');
        if ($expected === '' || ! hash_equals($expected, (string) $request->header('X-Internal-Token'))) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return $next($request);
    }
}
