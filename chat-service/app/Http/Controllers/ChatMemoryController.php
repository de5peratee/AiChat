<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Models\Chat;
use App\Models\ChatMemoryPin;
use App\Services\Entitlements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Память чата: ручное саммари и пины-факты (TICKET-017). */
final class ChatMemoryController extends Controller
{
    public function __construct(private readonly Entitlements $entitlements) {}

    public function summary(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        return response()->json(['data' => [
            'summary' => $chat->summary,
            'summary_upto_message_id' => $chat->summary_upto_message_id,
        ]]);
    }

    /** Ручная правка хроники: summary_upto не трогаем — job продолжит с прежней точки. */
    public function updateSummary(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $validated = $request->validate(['summary' => ['present', 'nullable', 'string', 'max:20000']]);
        $chat->update(['summary' => $validated['summary']]);

        return response()->json(['data' => ['summary' => $chat->summary]]);
    }

    public function indexPins(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        return response()->json(['data' => $chat->pins()->orderBy('id')->get()->map($this->pinPayload(...))]);
    }

    public function storePin(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $validated = $request->validate(['content' => ['required', 'string', 'min:1', 'max:500']]);

        $limit = $this->entitlements->pinsLimit((int) $chat->user_id);
        if ($chat->pins()->count() >= $limit) {
            throw ValidationException::withMessages(['content' => ["Достигнут лимит {$limit} пинов на чат."]]);
        }

        $pin = $chat->pins()->create([
            'content' => $validated['content'],
            'created_by' => $request->attributes->get('identity')?->id ?? 0,
            'is_ai' => false,
        ]);

        return response()->json(['data' => $this->pinPayload($pin)], 201);
    }

    public function destroyPin(Request $request, Chat $chat, ChatMemoryPin $pin): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        if ((int) $pin->chat_id !== (int) $chat->id) {
            abort(404);
        }
        $pin->delete();

        return response()->json(null, 204);
    }

    /** @return array<string, mixed> */
    private function pinPayload(ChatMemoryPin $pin): array
    {
        return [
            'id' => $pin->id,
            'content' => $pin->content,
            'is_ai' => $pin->is_ai,
            'created_at' => $pin->created_at?->toIso8601String(),
        ];
    }

    private function authorizeChat(Request $request, Chat $chat): void
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $chat)) {
            abort(404);
        }
    }
}
