<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\StoreLoreEntryRequest;
use App\Http\Requests\UpdateLoreEntryRequest;
use App\Http\Resources\WorldLoreEntryResource;
use App\Models\World;
use App\Models\WorldLoreEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class WorldLoreEntryController extends Controller
{
    public function index(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($world->visibility !== 'public' && ! $world->isOwnedBy($identity)) {
            abort(404);
        }

        $query = $world->loreEntries()->orderByDesc('priority')->orderByDesc('sort_order');
        if (! $world->isOwnedBy($identity)) {
            $query->where('enabled', true);
        }

        return response()->json(['data' => WorldLoreEntryResource::collection($query->get())]);
    }

    public function store(StoreLoreEntryRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        if (! $world->isOwnedBy($identity)) {
            abort(403);
        }

        return response()->json(['data' => new WorldLoreEntryResource(
            $world->loreEntries()->create($request->validated())
        )], 201);
    }

    public function update(UpdateLoreEntryRequest $request, WorldLoreEntry $lore): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $lore)) {
            abort(403);
        }
        $lore->update($request->validated());

        return response()->json(['data' => new WorldLoreEntryResource($lore)]);
    }

    public function destroy(Request $request, WorldLoreEntry $lore): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $lore)) {
            abort(403);
        }
        $lore->delete();

        return response()->json(null, 204);
    }
}
