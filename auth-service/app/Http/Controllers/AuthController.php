<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateMeRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Services\Entitlements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated(), $request->ip());

        return response()->json([
            'data' => [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
        );

        return response()->json([
            'data' => [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => new UserResource($request->user())]]);
    }

    /** Матрица прав текущего плана (TICKET-031): единый источник для фронта и сервисов. */
    public function entitlements(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => app(Entitlements::class)->for($user->plan)]);
    }

    /** Настройки профиля: имя, аватар, возрастное подтверждение (NSFW-gate, 023). */
    public function updateMe(UpdateMeRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json(['data' => ['user' => new UserResource($user)]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return response()->json(['data' => ['revoked' => true]]);
    }

    /**
     * Gateway-introspect: по Authorization: Bearer + X-Internal-Token
     * возвращает юзера (gateway кэширует 60с и пробрасывает X-User-Id).
     */
    public function internalMe(Request $request): JsonResponse
    {
        $user = $this->auth->userFromBearerToken($request->bearerToken());
        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json(['data' => ['user' => new UserResource($user)]]);
    }
}
