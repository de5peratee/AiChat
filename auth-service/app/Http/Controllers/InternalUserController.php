<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Внутренняя ручка для chat-service: имя юзера и его default user_persona
 * (нужны для {{user_name}}/{{user}} при сборке контекста, TICKET-015).
 */
final class InternalUserController extends Controller
{
    public function show(User $user): JsonResponse
    {
        $persona = $user->defaultPersona();

        return response()->json(['data' => [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'plan' => $user->plan,
                'age_confirmed' => $user->age_confirmed,
                'entitlements' => app(Entitlements::class)->for($user->plan),
            ],
            'persona' => $persona === null ? null : [
                'name' => $persona->name,
                'details' => $persona->details,
            ],
        ]]);
    }

    /** Батч минимальных данных авторов (для world-service — создатели миров). */
    public function batch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['present', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        if ($ids === []) {
            return response()->json(['data' => ['users' => []]]);
        }

        $users = User::query()
            ->whereIn('id', $ids)
            ->get(['id', 'name', 'avatar_url'])
            ->map(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar_url' => $user->avatar_url,
            ])
            ->values();

        return response()->json(['data' => ['users' => $users]]);
    }
}
