<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\StoreWorldRequest;
use App\Http\Requests\UpdateWorldRequest;
use App\Http\Resources\WorldResource;
use App\Models\World;
use App\Services\WorldDeleter;
use App\Services\WorldService;
use App\Support\OwnerDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class WorldController extends Controller
{
    public function __construct(
        private readonly WorldService $worlds,
        private readonly WorldDeleter $deleter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'genre' => ['sometimes', 'string', 'in:'.implode(',', World::GENRES)],
            'tag' => ['sometimes', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'search' => ['sometimes', 'string', 'max:200'],
            // Витрина автора: чужие — только публичные, свои — все (следствие visibleTo).
            'owner_id' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');

        // Public-каталог для гостей кэшируем 60с; личные выборки — всегда свежие
        $cacheKey = $identity === null
            ? 'worlds:public:'.md5(json_encode($validated))
            : null;

        $load = function () use ($validated, $identity) {
            $query = World::query()->visibleTo($identity)->latest('id');
            if (! empty($validated['genre'])) {
                $query->where('genre', $validated['genre']);
            }
            if (! empty($validated['tag'])) {
                $query->withTag($validated['tag']);
            }
            if (! empty($validated['search'])) {
                $query->search($validated['search']);
            }
            if (! empty($validated['owner_id'])) {
                $query->where('owner_id', (int) $validated['owner_id']);
            }

            return $query->paginate($validated['per_page'] ?? 20);
        };

        $page = $cacheKey !== null
            ? Cache::remember($cacheKey, 60, $load)
            : $load();

        app(OwnerDirectory::class)->prime($page->getCollection()->pluck('owner_id')->all());

        return WorldResource::collection($page)->response();
    }

    public function store(StoreWorldRequest $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        Gate::forUser($identity)->authorize('create', World::class);
        $this->assertWorldLimit($identity);

        $world = $this->worlds->create($identity->id, $request->validated());

        return response()->json(['data' => new WorldResource($world)], 201);
    }

    /** Free-лимит миров: Pro — без ограничений. */
    private function assertWorldLimit(ServiceIdentity $identity): void
    {
        $limit = config('worlds.free_limit');

        if ($identity->plan === 'pro' || $limit === null) {
            return;
        }

        $count = World::query()->where('owner_id', $identity->id)->count();
        if ($count >= (int) $limit) {
            throw ValidationException::withMessages([
                'world' => ["Free-план: не более {$limit} миров. Оформите Pro для безлимита."],
            ]);
        }
    }

    public function show(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $world)) {
            abort(404); // чужой private неотличим от несуществующего
        }

        app(OwnerDirectory::class)->prime([$world->owner_id]);

        return response()->json(['data' => new WorldResource($world)]);
    }

    public function update(UpdateWorldRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $world)) {
            abort(403);
        }

        return response()->json(['data' => new WorldResource($this->worlds->update($world, $request->validated()))]);
    }

    public function destroy(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $world)) {
            abort(403);
        }

        $force = $request->boolean('force');
        $count = $this->deleter->countChats($world);

        if ($count > 0 && ! $force) {
            return response()->json([
                'code' => 'WORLD_HAS_CHATS',
                'message' => "В мире {$count} чатов. Удаление возможно только вместе с ними.",
                'chats_count' => $count,
            ], 409);
        }

        if (! $this->deleter->delete($world, $force)) {
            return response()->json([
                'code' => 'WORLD_HAS_CHATS',
                'message' => "В мире {$count} чатов. Удаление возможно только вместе с ними.",
                'chats_count' => $count,
            ], 409);
        }

        return response()->json(null, 204);
    }
}
