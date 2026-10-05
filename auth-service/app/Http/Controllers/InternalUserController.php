<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Http\JsonResponse;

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
}
