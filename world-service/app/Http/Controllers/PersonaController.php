<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdatePersonaRequest;
use App\Http\Resources\PersonaResource;
use App\Models\Persona;
use App\Models\World;
use App\Services\PersonaFeedbackService;
use App\Services\PersonaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class PersonaController extends Controller
{
    public function __construct(private readonly PersonaService $personas) {}

    public function index(Request $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (! $this->canSeeWorld($identity, $world)) {
            abort(404);
        }

        $query = $world->personas()->latest();
        if (! $world->isOwnedBy($identity)) {
            $query->where('is_hidden', false);
        }

        return response()->json(['data' => PersonaResource::collection($query->get())]);
    }

    public function store(StorePersonaRequest $request, World $world): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        // Класс политики определяется первым элементом массива (Persona → PersonaPolicy),
        // $world передаётся вторым аргументом в createInWorld().
        if (Gate::forUser($identity)->denies('createInWorld', [Persona::class, $world])) {
            abort(403);
        }

        $persona = $this->personas->create(
            $world->id,
            $request->validated(),
            $request->file('avatar_upload')
        );

        return response()->json(['data' => new PersonaResource($persona)], 201);
    }

    public function show(Request $request, Persona $persona): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if (Gate::forUser($identity)->denies('view', $persona)) {
            abort(404);
        }

        return response()->json(['data' => new PersonaResource($persona->load('world'))]);
    }

    public function update(UpdatePersonaRequest $request, Persona $persona): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $persona)) {
            abort(403);
        }

        return response()->json(['data' => new PersonaResource(
            $this->personas->update($persona, $request->validated(), $request->file('avatar_upload'))
        )]);
    }

    public function destroy(Request $request, Persona $persona): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || Gate::forUser($identity)->denies('manage', $persona)) {
            abort(403);
        }
        $persona->delete();

        return response()->json(null, 204);
    }

    public function feedback(Request $request, World $world, Persona $persona): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $world->isOwnedBy($identity) || $persona->world_id !== $world->id) {
            abort($identity === null ? 401 : 403);
        }

        return response()->json(['data' => PersonaFeedbackService::get($persona->id)]);
    }

    private function canSeeWorld(?ServiceIdentity $identity, World $world): bool
    {
        return $world->visibility === 'public' || $world->isOwnedBy($identity);
    }
}
