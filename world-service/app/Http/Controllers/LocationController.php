<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\ReorderLocationsRequest;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Models\World;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locations) {}

    public function index(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($world->visibility !== 'public' && ! $world->isOwnedBy($identity)) {
            abort(404);
        }

        return response()->json(['data' => LocationResource::collection(
            $world->locations()->orderBy('sort_order')->orderBy('id')->get()
        )]);
    }

    public function store(StoreLocationRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('createInWorld', [Location::class, $world])) {
            abort(403);
        }

        return response()->json(['data' => new LocationResource(
            $this->locations->create($world->id, $request->validated())
        )], 201);
    }

    public function update(UpdateLocationRequest $request, Location $location): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $location)) {
            abort(403);
        }

        return response()->json(['data' => new LocationResource(
            $this->locations->update($location, $request->validated())
        )]);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $location)) {
            abort(403);
        }
        $location->delete();

        return response()->json(null, 204);
    }

    /** Атомарный reorder: при неизвестном/чужом id — 422 и порядок не меняется. */
    public function reorder(ReorderLocationsRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $world->isOwnedBy($identity)) {
            abort(403);
        }

        $orderedIds = array_map(intval(...), $request->validated()['ordered_ids']);

        DB::transaction(function () use ($world, $orderedIds): void {
            $existing = $world->locations()->lockForUpdate()->pluck('id')->all();
            $missing = array_diff($orderedIds, $existing);
            if ($missing !== [] || count($orderedIds) !== count($existing)) {
                throw ValidationException::withMessages([
                    'ordered_ids' => ['Список должен содержать ровно все локации мира.'],
                ]);
            }

            foreach ($orderedIds as $position => $id) {
                Location::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return response()->json(['data' => LocationResource::collection(
            $world->locations()->orderBy('sort_order')->get()
        )]);
    }
}
