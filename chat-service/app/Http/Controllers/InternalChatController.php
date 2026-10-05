<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Services\WorldClient;
use Illuminate\Http\JsonResponse;

/**
 * Внутренняя ручка для realtime-service (auth каналов private-chat.*):
 * кто участник чата и кто владелец мира.
 */
final class InternalChatController extends Controller
{
    public function __construct(private readonly WorldClient $worlds) {}

    public function members(Chat $chat): JsonResponse
    {
        $world = $this->worlds->world($chat->world_id);

        return response()->json(['data' => [
            'members' => [(int) $chat->user_id],
            'world_owner_id' => $world !== null ? (int) $world['owner_id'] : null,
        ]]);
    }
}
