<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Chat;
use Illuminate\Http\JsonResponse;

/** Internal: чаты мира для guard'а удаления мира (TICKET-034). */
final class InternalWorldChatsController extends Controller
{
    public function count(int $world): JsonResponse
    {
        return response()->json(['data' => [
            'count' => Chat::query()->where('world_id', $world)->count(),
        ]]);
    }

    /** Soft-delete всех чатов мира вместе с сообщениями; идемпотентно. */
    public function destroy(int $world): JsonResponse
    {
        $deleted = 0;

        Chat::query()
            ->where('world_id', $world)
            ->orderBy('id')
            ->chunkById(100, function ($chats) use (&$deleted): void {
                foreach ($chats as $chat) {
                    $chat->messages()->delete();
                    $chat->delete();
                    $deleted++;
                }
            });

        return response()->json(['data' => ['deleted' => $deleted]]);
    }
}
