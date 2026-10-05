<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UserPersonaRequest;
use App\Http\Resources\UserPersonaResource;
use App\Models\UserPersona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserPersonaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $personas = $request->user()->personas()->latest()->get();

        return response()->json(['data' => UserPersonaResource::collection($personas)]);
    }

    public function store(UserPersonaRequest $request): JsonResponse
    {
        $persona = $request->user()->personas()->create($request->validated());

        return response()->json(['data' => new UserPersonaResource($persona)], 201);
    }

    public function update(UserPersonaRequest $request, UserPersona $persona): JsonResponse
    {
        $this->authorizePersona($request, $persona);
        $persona->update($request->validated());

        return response()->json(['data' => new UserPersonaResource($persona)]);
    }

    public function destroy(Request $request, UserPersona $persona): JsonResponse
    {
        $this->authorizePersona($request, $persona);
        $persona->delete();

        return response()->json(null, 204);
    }

    public function makeDefault(Request $request, UserPersona $persona): JsonResponse
    {
        $this->authorizePersona($request, $persona);
        $persona->update(['is_default' => true]);

        return response()->json(['data' => new UserPersonaResource($persona)]);
    }

    /** Чужой private-ресурс неотличим от несуществующего: 404 без утечек. */
    private function authorizePersona(Request $request, UserPersona $persona): void
    {
        if ($persona->user_id !== $request->user()->id) {
            abort(404);
        }
    }
}
