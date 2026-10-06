<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\PublicUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** Публичный профиль автора для витрины миров (TICKET-069). */
final class UserProfileController extends Controller
{
    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => new PublicUserResource($user)]);
    }
}
