<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\StoreChatRequest;
use App\Http\Requests\UpdateChatRequest;
use App\Http\Resources\ChatResource;
use App\Models\Chat;
use App\Services\ChatPresenter;
use App\Services\ChatService;
use App\Services\SendGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chats,
        private readonly ChatPresenter $presenter,
        private readonly SendGateService $gate,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $validated = $request->validate([
            'archived' => ['sometimes', 'boolean'],
            'world_id' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Chat::query()
            ->where('user_id', $identity->id)
            ->where('is_archived', (bool) ($validated['archived'] ?? false))
            ->withCount('messages')
            ->with(['messages' => fn ($q) => $q->active()->latest('id')->limit(1)]);

        if (! empty($validated['world_id'])) {
            $query->where('world_id', $validated['world_id']);
        }

        // Паттерн ChatGPT sidebar: pinned всегда сверху, дальше свежие
        $chats = $query
            ->orderByDesc('is_pinned')
            ->orderByRaw('last_message_at DESC NULLS LAST')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20);

        $chats->getCollection()->transform(fn (Chat $chat): Chat => $this->presenter->present($chat));

        return ChatResource::collection($chats)->response();
    }

    public function store(StoreChatRequest $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $this->gate->assertCanCreateChat((int) $request->validated()['world_id'], $identity);
        $result = $this->chats->create($identity, $request->validated());

        return response()->json(['data' => new ChatResource($this->presenter->present($result['chat']))], 201);
    }

    public function show(Request $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(404);
        }
        $chat->loadCount('messages');

        return response()->json(['data' => new ChatResource($this->presenter->present($chat))]);
    }

    public function update(UpdateChatRequest $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('update', $chat)) {
            abort(403);
        }

        return response()->json(['data' => new ChatResource($this->presenter->present($this->chats->update($chat, $request->validated())))]);
    }

    public function destroy(Request $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('delete', $chat)) {
            abort(403);
        }
        $this->chats->delete($chat);

        return response()->json(null, 204);
    }
}
