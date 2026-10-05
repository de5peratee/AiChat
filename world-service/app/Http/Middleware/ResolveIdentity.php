<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Auth\ServiceIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Кладёт identity из gateway-заголовков в атрибуты (null для гостей). */
final class ResolveIdentity
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->header('X-User-Id');
        if ($userId !== null && ctype_digit((string) $userId)) {
            $plan = (string) $request->header('X-User-Plan', 'free');
            $request->attributes->set('identity', new ServiceIdentity(
                (int) $userId,
                $request->header('X-User-Is-Admin') === '1',
                in_array($plan, ['free', 'pro'], true) ? $plan : 'free',
            ));
        }

        return $next($request);
    }
}
