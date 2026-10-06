<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\StoreChatShareRequest;
use App\Http\Resources\ChatShareResource;
use App\Http\Resources\SharedChatResource;
use App\Models\Chat;
use App\Models\ChatShare;
use App\Services\WorldClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Шаринг диалога публичной ссылкой (ChatGPT shared conversation; TICKET-009 follow-up). */
final class ChatShareController extends Controller
{
    public function __construct(private readonly WorldClient $worlds) {}

    public function store(StoreChatShareRequest $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(403);
        }

        // Один активный шар на чат: перевыпуск отзывает старый токен
        $chat->shares()->delete();
        $share = $chat->shares()->create([
            'share_token' => Str::random(32),
            'created_by' => $identity->id,
            'expires_at' => $request->validated()['expires_at'] ?? null,
        ]);

        return response()->json(['data' => new ChatShareResource($share)], 201);
    }

    public function destroy(Request $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(403);
        }
        $chat->shares()->delete();

        return response()->json(null, 204);
    }

    /** Публичная read-only лента (без авторизации). */
    public function show(string $token): JsonResponse
    {
        $share = ChatShare::where('share_token', $token)->with('chat')->first();
        if ($share === null) {
            abort(404);
        }
        if ($share->isExpired()) {
            abort(410, 'Ссылка истекла.');
        }

        $chat = $share->chat;
        $world = $this->worlds->world($chat->world_id);
        $chat->setAttribute('world_title', $world['title'] ?? null);
        if ($chat->persona_id !== null) {
            $persona = $this->worlds->persona($chat->world_id, (int) $chat->persona_id);
            $chat->setAttribute('persona_name', $persona['name'] ?? null);
        }
        $chat->setRelation('messages', $chat->messages()->active()->orderBy('id')->get());

        return response()->json(['data' => new SharedChatResource($chat)]);
    }
}
