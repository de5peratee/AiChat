<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuthClient;
use Illuminate\Http\JsonResponse;

/** Internal: сброс кэша данных пользователя (после правок в админке). */
final class InternalUserCacheController extends Controller
{
    public function __construct(private readonly AuthClient $auth) {}

    public function forget(int $user): JsonResponse
    {
        $this->auth->forget($user);

        return response()->json(['data' => ['forgotten' => true, 'user_id' => $user]]);
    }
}
