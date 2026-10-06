<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\EditMessageRequest;
use App\Http\Requests\RateMessageRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use App\Jobs\DeleteMessageOperation;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageOperation;
use App\Services\MessageOperationService;
use App\Services\MessageService;
use App\Services\SendGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MessageController extends Controller
{
    public function __construct(
        private readonly MessageService $messages,
        private readonly SendGateService $gate,
        private readonly MessageOperationService $operations,
    ) {}

    /** Keyset-пагинация по id (ASC для ленты): активные варианты + variants_count. */
    public function index(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        $cursor = max(0, (int) $request->query('cursor', 0));
        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);

        $rows = Message::forChat($chat->id)->active()->activeVariants()
            ->when($cursor > 0, fn ($q) => $q->where('id', '>', $cursor))
            ->orderBy('id')
            ->limit($perPage + 1)
            ->get();

        $hasMore = $rows->count() > $perPage;
        $page = $rows->take($perPage);

        $parentIds = $page->where('role', 'assistant')->whereNotNull('parent_id')->pluck('parent_id')->unique();
        $variantCounts = Message::whereIn('parent_id', $parentIds)
            ->selectRaw('parent_id, count(*) as cnt')->groupBy('parent_id')
            ->pluck('cnt', 'parent_id');

        $active = $page
            ->map(function (Message $m) use ($variantCounts): Message {
                if ($m->role === 'assistant' && $m->parent_id !== null) {
                    $m->variants_count = (int) ($variantCounts[$m->parent_id] ?? 1);
                }

                return $m;
            })->values();

        return response()->json([
            'data' => MessageResource::collection($active),
            'meta' => [
                'next_cursor' => $hasMore ? $page->last()?->id : null,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(StoreMessageRequest $request, Chat $chat): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('send', [Message::class, $chat])) {
            abort(403);
        }
        $this->gate->assertCanSend($chat, $identity);

        $result = $this->messages->send($chat, $request->validated());

        return response()->json(
            ['data' => new MessageResource($result['message'])],
            $result['created'] ? 202 : 200,
        );
    }

    public function edit(EditMessageRequest $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);
        $new = $this->messages->edit($message->chat, $message, $request->validated());

        return response()->json(['data' => new MessageResource($new)], 202);
    }

    /** Все варианты ответа (свайпы ←/→): активный — последний по variant_index. */
    public function variants(Request $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);
        $parentId = $message->role === 'assistant' ? $message->parent_id : $message->id;
        if ($parentId === null) {
            return response()->json(['data' => []]);
        }

        $variants = Message::where('parent_id', $parentId)->orderBy('variant_index')->get();
        $maxIndex = (int) $variants->where('status', '!=', 'superseded')->max('variant_index');

        return response()->json(['data' => $variants->map(fn (Message $m): array => [
            'id' => $m->id,
            'variant_index' => $m->variant_index,
            'content' => $m->content,
            'status' => $m->status,
            'model_used' => $m->model_used,
            'active' => $m->status !== 'superseded' && (int) $m->variant_index === $maxIndex,
            'created_at' => $m->created_at?->toIso8601String(),
        ])->values()]);
    }

    /** Выбор ветки: выбранный вариант становится активным, поздние сообщения инвалидируются. */
    public function activateVariant(Request $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);
        $this->messages->activateVariant($message);

        return response()->json(['data' => [
            'active_variant_id' => $message->id,
            'parent_id' => $message->parent_id,
        ]]);
    }

    public function rate(RateMessageRequest $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);
        $rated = $this->messages->rate($message, (int) $request->validated()['value']);

        return response()->json(['data' => new MessageResource($rated)]);
    }

    public function unrate(Request $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);
        $unrated = $this->messages->unrate($message);

        return response()->json(['data' => new MessageResource($unrated)]);
    }

    public function stop(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $this->messages->stop($chat->id);

        return response()->json(['data' => ['stopped' => true]], 202);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $this->authorizeMessage($request, $message);

        $validated = $request->validate(['operation_id' => ['sometimes', 'nullable', 'uuid']]);
        $operation = $this->operations->start(
            $message->chat_id,
            MessageOperation::TYPE_DELETE,
            $message->id,
            [],
            $validated['operation_id'] ?? null,
        );

        if ($operation->wasRecentlyCreated) {
            DeleteMessageOperation::dispatch($operation->id);
        }

        $operation->refresh();

        return response()->json(['data' => [
            'operation_id' => $operation->operation_id,
            'status' => $operation->status,
        ]], 202);
    }

    private function authorizeChat(Request $request, Chat $chat): void
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(404);
        }
    }

    private function authorizeMessage(Request $request, Message $message): void
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('delete', $message)) {
            abort(403);
        }
    }
}
