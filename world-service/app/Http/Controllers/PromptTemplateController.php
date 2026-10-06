<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\ServiceIdentity;
use App\Http\Requests\PreviewPromptTemplateRequest;
use App\Http\Requests\StorePromptTemplateRequest;
use App\Http\Requests\UpdatePromptTemplateRequest;
use App\Http\Resources\PromptTemplateResource;
use App\Models\Location;
use App\Models\Persona;
use App\Models\PromptTemplate;
use App\Models\World;
use App\Services\PromptPreviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class PromptTemplateController extends Controller
{
    public function __construct(private readonly PromptPreviewService $previews) {}

    public function index(Request $request): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null) {
            abort(401);
        }

        return response()->json(['data' => PromptTemplateResource::collection(
            PromptTemplate::query()->visibleTo($identity->id)->orderByDesc('is_system')->orderBy('name')->get()
        )]);
    }

    public function store(StorePromptTemplateRequest $request): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $this->assertPro($identity);

        $template = PromptTemplate::create([
            ...$request->validated(),
            'owner_id' => $identity->id,
            'is_system' => false,
        ]);

        return response()->json(['data' => new PromptTemplateResource($template)], 201);
    }

    public function update(UpdatePromptTemplateRequest $request, PromptTemplate $prompt_template): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $prompt_template->isOwnedBy($identity->id)) {
            abort(403);
        }
        $this->assertPro($identity);
        $prompt_template->update($request->validated());

        return response()->json(['data' => new PromptTemplateResource($prompt_template)]);
    }

    public function destroy(Request $request, PromptTemplate $prompt_template): JsonResponse
    {
        /** @var ServiceIdentity|null $identity */
        $identity = $request->attributes->get('identity');
        if ($identity === null || ! $prompt_template->isOwnedBy($identity->id)) {
            abort(403);
        }
        $this->assertPro($identity);
        $prompt_template->delete();

        return response()->json(null, 204);
    }

    /** Кастомные промпты — только Pro. */
    private function assertPro(?ServiceIdentity $identity): void
    {
        if (($identity?->plan ?? 'free') !== 'pro') {
            throw ValidationException::withMessages(['plan' => ['Создание своих промптов доступно на Pro.']]);
        }
    }

    public function preview(PreviewPromptTemplateRequest $request, PromptTemplate $prompt_template): JsonResponse
    {
        /** @var ServiceIdentity $identity */
        $identity = $request->attributes->get('identity');
        $visible = $prompt_template->is_system || $prompt_template->owner_id === $identity->id;
        if (! $visible) {
            abort(403);
        }

        $data = $request->validated();
        $world = World::findOrFail($data['world_id']);
        Gate::forUser($identity)->authorize('view', $world);

        $persona = null;
        if (! empty($data['persona_id'])) {
            $persona = Persona::findOrFail($data['persona_id']);
            if ($persona->world_id !== $world->id) {
                throw ValidationException::withMessages(['persona_id' => ['Персона из другого мира.']]);
            }
            Gate::forUser($identity)->authorize('view', $persona);
        }

        $location = null;
        if (! empty($data['location_id'])) {
            $location = Location::findOrFail($data['location_id']);
            if ($location->world_id !== $world->id) {
                throw ValidationException::withMessages(['location_id' => ['Локация из другого мира.']]);
            }
        }

        return response()->json(['data' => $this->previews->render($prompt_template, $world, $persona, $location)]);
    }
}
