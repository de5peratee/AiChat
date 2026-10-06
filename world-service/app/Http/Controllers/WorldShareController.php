<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\ForkWorldRequest;
use App\Http\Requests\StoreWorldShareRequest;
use App\Http\Resources\SharedWorldResource;
use App\Http\Resources\WorldResource;
use App\Http\Resources\WorldShareResource;
use App\Models\World;
use App\Models\WorldShare;
use App\Services\WorldShareService;
use App\Support\OwnerDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WorldShareController extends Controller
{
    public function __construct(private readonly WorldShareService $shares) {}

    /** Создание/перевыпуск публичной ссылки (только owner). */
    public function store(StoreWorldShareRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        if (! $world->isOwnedBy($identity)) {
            abort(403);
        }

        $validated = $request->validated();
        $share = $this->shares->createShare(
            $world,
            $identity->id,
            $validated['permission'] ?? 'view',
            $validated['expires_at'] ?? null,
        );

        return response()->json(['data' => new WorldShareResource($share)], 201);
    }

    public function destroy(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $world->isOwnedBy($identity)) {
            abort(403);
        }
        $this->shares->revoke($world);

        return response()->json(null, 204);
    }

    /** Публичная read-only витрина по токену (без авторизации). */
    public function show(string $token): JsonResponse
    {
        $share = WorldShare::where('share_token', $token)->with('world')->first();
        if ($share === null || $share->world === null) {
            abort(404);
        }
        if ($share->isExpired()) {
            abort(410, 'Ссылка истекла.');
        }
        if ($share->world->is_hidden) {
            abort(404);
        }

        $world = $share->world->load([
            'personas' => fn ($q) => $q->where('is_hidden', false)->latest('id'),
            'locations' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
        ]);

        app(OwnerDirectory::class)->prime([$world->owner_id]);

        return response()->json(['data' => new SharedWorldResource($world)]);
    }

    /**
     * Fork: публичный мир или владелец — свободно; закрытый — только с fork-токеном.
     */
    public function fork(ForkWorldRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');

        if (! $this->canFork($request, $world, $identity)) {
            abort(403);
        }

        $copy = $this->shares->fork($world, $identity->id);

        return response()->json(['data' => new WorldResource($copy)], 201);
    }

    private function canFork(ForkWorldRequest $request, World $world, ServiceIdentity $identity): bool
    {
        if ($world->isOwnedBy($identity) || $world->visibility === 'public') {
            return true;
        }

        $token = $request->validated()['share_token'] ?? null;
        if ($token === null) {
            return false;
        }

        $share = $world->shares()->where('share_token', $token)->first();

        return $share !== null && ! $share->isExpired() && $share->permission === 'fork';
    }
}
