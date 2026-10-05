<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Jobs\GenerateAiReply;
use App\Llm\LlmClient;
use App\Models\Chat;
use App\Models\ChatMemoryPin;
use App\Models\Message;
use App\Services\ChatPresenter;
use App\Services\WorldClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Управление диалогом (TICKET-013): regenerate, auto-rename, pin/archive,
 * поиск, export/import, fork-from-message.
 */
final class ChatManageController extends Controller
{
    public function __construct(
        private readonly WorldClient $worlds,
        private readonly LlmClient $llm,
        private readonly ChatPresenter $presenter,
    ) {}

    /** Перегенерировать ответ: новый вариант с тем же parent_id (свайпы ←/→). */
    public function regenerate(Request $request, Message $message): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $message)) {
            abort(403);
        }
        if ($message->role !== 'assistant' || $message->parent_id === null) {
            throw ValidationException::withMessages(['message' => ['Перегенерировать можно только ответ ассистента.']]);
        }

        // Не последний ответ — нельзя (иначе «повиснет» ветка)
        $laterExists = Message::where('chat_id', $message->chat_id)
            ->where('id', '>', $message->id)
            ->whereNotIn('status', ['superseded'])
            ->exists();
        if ($laterExists) {
            throw ValidationException::withMessages(['message' => ['Перегенерировать можно только последний ответ.']]);
        }

        GenerateAiReply::dispatch($message->chat_id, (int) $message->parent_id, $message->id);

        return response()->json(['data' => ['queued' => true, 'variant_index' => $message->variant_index + 1]], 202);
    }

    /** Дешёвое автоназвание чата; фолбэк — первые 40 символов первого user-сообщения. */
    public function renameAuto(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        $firstUser = $chat->messages()->where('role', 'user')->active()->orderBy('id')->value('content');
        $fallback = mb_substr((string) $firstUser, 0, 40);
        $transcript = $chat->messages()->active()->activeVariants()->orderBy('id')->limit(6)->get()
            ->map(fn (Message $m): string => ($m->role === 'user' ? 'Игрок: ' : 'Мир: ').$m->content)
            ->all();

        try {
            $title = $this->llm->rename($transcript, $fallback, ['chat_id' => $chat->id]);
        } catch (\Throwable) {
            $title = $fallback;
        }
        $title = $title !== '' ? mb_substr($title, 0, 150) : 'Новый чат';
        $chat->update(['title' => $title]);

        return response()->json(['data' => ['title' => $title]]);
    }

    public function togglePin(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $chat->update(['is_pinned' => ! $chat->is_pinned]);

        return response()->json(['data' => ['is_pinned' => $chat->is_pinned]]);
    }

    public function toggleArchive(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $chat->update(['is_archived' => ! $chat->is_archived]);

        return response()->json(['data' => ['is_archived' => $chat->is_archived]]);
    }

    /** Поиск по названию своих чатов (Ctrl+K-палитра; FTS по содержимому — v2). */
    public function search(Request $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);

        $chats = Chat::where('user_id', $identity->id)
            ->where('title', 'ILIKE', '%'.$validated['q'].'%')
            ->orderByRaw('last_message_at DESC NULLS LAST')
            ->limit(20)
            ->get();

        return response()->json(['data' => $chats->map(fn (Chat $c): array => [
            'id' => $c->id,
            'title' => $c->title,
            'world_id' => $c->world_id,
            'is_pinned' => $c->is_pinned,
            'last_message_at' => $c->last_message_at?->toIso8601String(),
        ])->values()]);
    }

    /** Экспорт чата (ST chat file management): export_version:1. */
    public function export(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $chat->load(['messages' => fn ($q) => $q->orderBy('id'), 'pins' => fn ($q) => $q->orderBy('id')]);

        return response()->json(['data' => [
            'export_version' => 1,
            'chat' => [
                'title' => $chat->title,
                'world_id' => $chat->world_id,
                'persona_id' => $chat->persona_id,
                'prompt_template_id' => $chat->prompt_template_id,
                'prompt_snapshot' => $chat->prompt_snapshot,
                'summary' => $chat->summary,
                'settings' => $chat->settings,
                'current_location_id' => $chat->current_location_id,
            ],
            'pins' => $chat->pins->map(fn (ChatMemoryPin $p): array => [
                'content' => $p->content,
                'is_ai' => $p->is_ai,
            ])->values(),
            'messages' => $chat->messages->map(fn (Message $m): array => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'parent_id' => $m->parent_id,
                'variant_index' => $m->variant_index,
                'status' => $m->status,
                'rating' => $m->rating,
                'model_used' => $m->model_used,
            ])->values(),
        ]]);
    }

    /** Импорт чужого/своего экспорта в доступный мир (валидация версии и схемы). */
    public function import(Request $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $validated = $request->validate([
            'world_id' => ['required', 'integer', 'min:1'],
            'payload' => ['required', 'array'],
            'payload.export_version' => ['required', 'integer', 'in:1'],
            'payload.chat' => ['required', 'array'],
            'payload.chat.title' => ['required', 'string', 'max:150'],
            'payload.messages' => ['required', 'array', 'max:2000'],
            'payload.messages.*.id' => ['required', 'integer'],
            'payload.messages.*.role' => ['required', 'string', 'in:user,assistant,system'],
            'payload.messages.*.content' => ['required', 'string', 'max:8000'],
            'payload.messages.*.parent_id' => ['sometimes', 'nullable', 'integer'],
            'payload.messages.*.variant_index' => ['sometimes', 'integer', 'min:0'],
            'payload.messages.*.status' => ['sometimes', 'string', 'in:sending,streaming,partial,done,failed,superseded'],
            'payload.messages.*.rating' => ['sometimes', 'nullable', 'integer', 'in:-1,1'],
            'payload.messages.*.model_used' => ['sometimes', 'nullable', 'string', 'max:60'],
            'payload.pins' => ['sometimes', 'array', 'max:30'],
            'payload.pins.*.content' => ['required', 'string', 'max:500'],
            'payload.pins.*.is_ai' => ['sometimes', 'boolean'],
        ]);

        $world = $this->worlds->world((int) $validated['world_id']);
        if ($world === null) {
            abort(404);
        }
        if (($world['visibility'] ?? 'private') !== 'public' && (int) ($world['owner_id'] ?? 0) !== $identity->id) {
            abort(403);
        }

        $chat = DB::transaction(function () use ($validated, $identity): Chat {
            $payload = $validated['payload'];
            $chat = Chat::create([
                'user_id' => $identity->id,
                'world_id' => (int) $validated['world_id'],
                'title' => (string) $payload['chat']['title'],
                'prompt_snapshot' => (array) ($payload['chat']['prompt_snapshot'] ?? []),
                'summary' => $payload['chat']['summary'] ?? null,
                'settings' => $payload['chat']['settings'] ?? null,
                'last_message_at' => now(),
            ]);

            /** @var array<int, int> $idMap старый id → новый id */
            $idMap = [];
            foreach ($payload['messages'] as $row) {
                $parentId = isset($row['parent_id'])
                    ? ($idMap[(int) $row['parent_id']] ?? null)
                    : null;
                $status = (string) ($row['status'] ?? 'done');
                $message = $chat->messages()->create([
                    'role' => $row['role'],
                    'content' => $row['content'],
                    'parent_id' => $parentId,
                    'variant_index' => (int) ($row['variant_index'] ?? 0),
                    'status' => in_array($status, ['done', 'partial', 'superseded'], true) ? $status : 'done',
                    'rating' => $row['rating'] ?? null,
                    'model_used' => $row['model_used'] ?? null,
                    'client_message_id' => (string) Str::uuid(),
                ]);
                $idMap[(int) $row['id']] = $message->id;
            }

            foreach ($payload['pins'] ?? [] as $pin) {
                $chat->pins()->create([
                    'content' => $pin['content'],
                    'created_by' => $identity->id,
                    'is_ai' => (bool) ($pin['is_ai'] ?? false),
                ]);
            }

            return $chat;
        });

        $this->worlds->chatsCount($chat->world_id, 1);

        return response()->json(['data' => $this->presenter->present($chat)], 201);
    }

    /** Ветка от сообщения: новый чат с копией истории до точки включительно (ST branch). */
    public function forkFromMessage(Request $request, Message $message): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $message)) {
            abort(403);
        }
        $source = $message->chat;
        $messages = $source->messages()
            ->where('id', '<=', $message->id)
            ->whereNotIn('status', ['superseded'])
            ->orderBy('id')
            ->get();

        $chat = DB::transaction(function () use ($source, $messages, $identity): Chat {
            $copy = Chat::create([
                'user_id' => $identity->id,
                'world_id' => $source->world_id,
                'persona_id' => $source->persona_id,
                'prompt_template_id' => $source->prompt_template_id,
                'title' => mb_substr('Форк: '.$source->title, 0, 150),
                'current_location_id' => $source->current_location_id,
                'prompt_snapshot' => $source->prompt_snapshot,
                'settings' => $source->settings,
                'last_message_at' => now(),
            ]);

            /** @var array<int, int> $idMap */
            $idMap = [];
            foreach ($messages as $row) {
                $messageCopy = $copy->messages()->create([
                    'role' => $row->role,
                    'content' => $row->content,
                    'parent_id' => $row->parent_id !== null ? ($idMap[$row->parent_id] ?? null) : null,
                    'variant_index' => $row->variant_index,
                    'status' => $row->status,
                    'model_used' => $row->model_used,
                    'client_message_id' => (string) Str::uuid(),
                ]);
                $idMap[$row->id] = $messageCopy->id;
            }

            return $copy;
        });

        $this->worlds->chatsCount($chat->world_id, 1);

        return response()->json(['data' => $this->presenter->present($chat), 'meta' => ['forked_from_message' => $message->id]], 201);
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
