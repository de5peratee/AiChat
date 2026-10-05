<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Events\LocationChanged;
use App\Http\Resources\LocationEventResource;
use App\Models\Chat;
use App\Models\LocationEvent;
use App\Services\WorldClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Ручной переход и таймлайн локаций (TICKET-016). */
final class ChatLocationController extends Controller
{
    public function __construct(private readonly WorldClient $worlds) {}

    public function move(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);
        $validated = $request->validate(['location_id' => ['required', 'integer', 'min:1']]);
        $targetId = (int) $validated['location_id'];

        $location = collect($this->worlds->locations((int) $chat->world_id))
            ->firstWhere('id', $targetId);
        if ($location === null) {
            abort(422, 'Локация не принадлежит миру чата.');
        }
        if ((int) $chat->current_location_id === $targetId) {
            return response()->json(['data' => ['moved' => false, 'location' => $location]]);
        }

        $fromId = $chat->current_location_id !== null ? (int) $chat->current_location_id : null;
        DB::transaction(function () use ($chat, $fromId, $targetId): void {
            LocationEvent::create([
                'chat_id' => $chat->id,
                'from_location_id' => $fromId,
                'to_location_id' => $targetId,
                'trigger' => 'manual',
                'confidence' => 1.0,
                'reason' => 'ручной переход',
            ]);
            $chat->update(['current_location_id' => $targetId]);
        });

        broadcast(new LocationChanged(
            $chat->id,
            (int) $chat->world_id,
            $fromId,
            $targetId,
            ['id' => (int) $location['id'], 'name' => (string) $location['name'], 'description' => $location['description'] ?? null],
            'ручной переход',
            1.0,
        ));

        return response()->json(['data' => ['moved' => true, 'location' => $location]], 202);
    }

    public function history(Request $request, Chat $chat): JsonResponse
    {
        $this->authorizeChat($request, $chat);

        return response()->json(['data' => LocationEventResource::collection(
            $chat->locationEvents()->orderBy('id')->get()
        )]);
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
