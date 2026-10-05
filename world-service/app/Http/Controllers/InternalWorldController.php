<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Persona;
use App\Models\PromptTemplate;
use App\Models\World;
use App\Services\LoreInjector;
use App\Services\WorldDeleter;
use Illuminate\Cache\RedisStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Внутренние ручки для других сервисов (chat-service/ai-orchestrator),
 * защищены X-Internal-Token (см. middleware internal.token).
 */
final class InternalWorldController extends Controller
{
    /** Витрина мира + стартовая локация для создания чата. */
    public function show(World $world): JsonResponse
    {
        $start = $world->locations()->where('is_start', true)->first();

        return response()->json(['data' => [
            'world' => [
                'id' => $world->id,
                'owner_id' => $world->owner_id,
                'title' => $world->title,
                'genre' => $world->genre,
                'description' => $world->description,
                'rules' => $world->rules,
                'tone' => $world->tone,
                'system_prompt' => $world->system_prompt,
                'visibility' => $world->visibility,
                'nsfw' => $world->nsfw,
                'is_hidden' => $world->is_hidden,
                'updated_at' => $world->updated_at?->toIso8601String(),
            ],
            'start_location' => $start === null ? null : [
                'id' => $start->id,
                'name' => $start->name,
                'description' => $start->description,
            ],
        ]]);
    }

    public function persona(World $world, Persona $persona): JsonResponse
    {
        abort_if($persona->world_id !== $world->id, 404);

        return response()->json(['data' => ['persona' => [
            'id' => $persona->id,
            'world_id' => $persona->world_id,
            'name' => $persona->name,
            'tagline' => $persona->tagline,
            'definition' => $persona->definition,
            'greetings' => $persona->greetings,
            'speaking_style' => $persona->speaking_style,
        ]]]);
    }

    public function template(Request $request, PromptTemplate $prompt_template): JsonResponse
    {
        $userId = (int) $request->query('user_id', 0);
        $visible = $prompt_template->is_system || $prompt_template->owner_id === $userId;
        abort_unless($visible, 404);

        return response()->json(['data' => ['template' => [
            'id' => $prompt_template->id,
            'name' => $prompt_template->name,
            'system_prompt_body' => $prompt_template->system_prompt_body,
            'temperature' => $prompt_template->temperature,
            'top_p' => $prompt_template->top_p,
            'max_tokens' => $prompt_template->max_tokens,
            'model' => $prompt_template->model,
            'few_shot_examples' => $prompt_template->few_shot_examples,
            'is_system' => $prompt_template->is_system,
        ]]]);
    }

    /** @return JsonResponse список локаций мира (для DetectLocation и move-валидации) */
    public function locations(World $world): JsonResponse
    {
        $locations = $world->locations()->orderBy('sort_order')->orderBy('id')->get();

        return response()->json(['data' => ['locations' => $locations->map(fn (Location $l): array => [
            'id' => $l->id,
            'name' => $l->name,
            'description' => $l->description,
            'is_start' => $l->is_start,
        ])->values()]]);
    }

    /** Сработавшие lore-записи по последним сообщениям (LoreInjector из 007). */
    public function loreMatches(Request $request, World $world): JsonResponse
    {
        $validated = $request->validate([
            'recent_messages' => ['present', 'array', 'max:20'],
            'recent_messages.*' => ['string', 'max:8000'],
        ]);

        return response()->json(['data' => app(LoreInjector::class)
            ->forWorld($world->id, $validated['recent_messages'])]);
    }

    /** Counter-cache числа чатов мира (инкремент при создании / декремент при удалении). */
    public function chatsCount(Request $request, World $world): JsonResponse
    {
        $validated = $request->validate(['delta' => ['required', 'integer', 'in:-1,1']]);

        $world->chats_count = max(0, $world->chats_count + $validated['delta']);
        $world->save();

        return response()->json(['data' => ['chats_count' => $world->chats_count]]);
    }

    /** Скрытие/возврат мира по жалобам (TICKET-023). */
    public function setHidden(Request $request, World $world): JsonResponse
    {
        $validated = $request->validate(['hidden' => ['required', 'boolean']]);
        $world->update(['is_hidden' => $validated['hidden']]);

        return response()->json(['data' => ['id' => $world->id, 'is_hidden' => $world->is_hidden]]);
    }

    /** Скрытие/возврат персоны по жалобам (TICKET-023). */
    public function setPersonaHidden(Request $request, Persona $persona): JsonResponse
    {
        $validated = $request->validate(['hidden' => ['required', 'boolean']]);
        $persona->update(['is_hidden' => $validated['hidden']]);

        return response()->json(['data' => ['id' => $persona->id, 'is_hidden' => $persona->is_hidden]]);
    }

    /** Удаление мира из админки (TICKET-034): force — вместе с чатами. */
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
