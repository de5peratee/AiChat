<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Persona;
use App\Models\World;
use App\Services\WorldDeleter;
use Illuminate\Cache\RedisStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Внутренние модерационные/платформенные ручки мира (X-Internal-Token):
 * скрытие сущностей, force-удаление, сброс публичного каталога.
 */
final class InternalModerationController extends Controller
{
    /** Скрытие/возврат мира по жалобам. */
    public function setHidden(Request $request, World $world): JsonResponse
    {
        $validated = $request->validate(['hidden' => ['required', 'boolean']]);
        $world->update(['is_hidden' => $validated['hidden']]);

        return response()->json(['data' => ['id' => $world->id, 'is_hidden' => $world->is_hidden]]);
    }

    /** Скрытие/возврат персоны по жалобам. */
    public function setPersonaHidden(Request $request, Persona $persona): JsonResponse
    {
        $validated = $request->validate(['hidden' => ['required', 'boolean']]);
        $persona->update(['is_hidden' => $validated['hidden']]);

        return response()->json(['data' => ['id' => $persona->id, 'is_hidden' => $persona->is_hidden]]);
    }

    /** Удаление мира из админки: force — вместе с чатами. */
    public function destroy(World $world, WorldDeleter $deleter): JsonResponse
    {
        $deletedChats = $deleter->deleteChats((int) $world->id);
        $world->shares()->delete();
        $world->delete();

        return response()->json(['data' => ['deleted' => true, 'chats_deleted' => $deletedChats]]);
    }

    /** Сброс публичного каталога (после правок мира в админке). */
    public function clearWorldsCatalogCache(): JsonResponse
    {
        $store = Cache::store();

        if (! $store instanceof RedisStore) {
            return response()->json(['data' => ['cleared' => 0]]);
        }

        $connection = $store->connection();
        $cleared = 0;

        foreach ($connection->keys('*worlds:public:*') as $key) {
            $connection->del($key);
            $cleared++;
        }

        return response()->json(['data' => ['cleared' => $cleared]]);
    }
}
