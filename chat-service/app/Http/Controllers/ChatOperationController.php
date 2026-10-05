<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Models\MessageOperation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Статус асинхронных операций чата (TICKET-028): polling-фолбэк к WS-событию. */
final class ChatOperationController extends Controller
{
    public function index(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        $query = MessageOperation::query()
            ->where('chat_id', $chat->id)
            ->orderByDesc('id')
            ->limit(20);

        if ($request->boolean('active')) {
            $query->whereIn('status', [MessageOperation::STATUS_QUEUED, MessageOperation::STATUS_RUNNING]);
        }

        return response()->json(['data' => $query->get()->map(fn (MessageOperation $op): array => $this->payload($op))->all()]);
    }

    public function show(Request $request, Chat $chat, string $operation): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        $found = MessageOperation::query()
            ->where('chat_id', $chat->id)
            ->where('operation_id', $operation)
            ->firstOrFail();

        return response()->json(['data' => $this->payload($found)]);
    }

    /** @return array<string, mixed> */
    private function payload(MessageOperation $operation): array
    {
        return [
            'operation_id' => $operation->operation_id,
            'chat_id' => $operation->chat_id,
            'message_id' => $operation->message_id,
            'type' => $operation->type,
            'status' => $operation->status,
            'result' => $operation->result,
            'error' => $operation->error,
            'created_at' => $operation->created_at?->toIso8601String(),
            'updated_at' => $operation->updated_at?->toIso8601String(),
        ];
    }

    private function authorizeChat(Request $request, Chat $chat): void
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(403);
        }
    }
}
