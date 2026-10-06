<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Models\Moderation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Админ-лента flagged-сообщений. */
final class ModerationAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $identity->isAdmin) {
            abort(403);
        }
        $validated = $request->validate([
            'action' => ['sometimes', 'string', 'in:allow,warn,block'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $rows = Moderation::query()
            ->when(! empty($validated['action']), fn ($q) => $q->where('action', $validated['action']))
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $rows->getCollection()->map(fn (Moderation $moderation): array => [
                'id' => $moderation->id,
                'chat_id' => $moderation->chat_id,
                'message_id' => $moderation->message_id,
                'flag' => $moderation->flag,
                'score' => $moderation->score,
                'action' => $moderation->action,
                'created_at' => $moderation->created_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $rows->total(), 'current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage()],
        ]);
    }
}
