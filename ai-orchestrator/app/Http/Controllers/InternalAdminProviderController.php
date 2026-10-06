<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Llm\ProviderPingService;
use App\Llm\ProviderRegistry;
use App\Models\LlmProvider as LlmProviderRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Internal admin-API реестра LLM-провайдеров.
 * Вызывается только из admin-service с X-Internal-Token; секреты не возвращаются.
 */
final class InternalAdminProviderController extends Controller
{
    public function __construct(
        private readonly ProviderRegistry $registry,
        private readonly ProviderPingService $ping,
    ) {}

    public function index(): JsonResponse
    {
        $providers = LlmProviderRecord::query()->orderByDesc('is_default')->orderBy('id')->get();

        return response()->json(['data' => $providers->map(fn (LlmProviderRecord $p): array => $this->payload($p))->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());

        $this->assertBaseUrl($validated['driver'], $validated['base_url'] ?? null);

        $isFirst = ! LlmProviderRecord::query()->where('is_default', true)->exists();
        $isDefault = $isFirst || (bool) ($validated['is_default'] ?? false);

        $provider = DB::transaction(function () use ($validated, $isDefault): LlmProviderRecord {
            if ($isDefault) {
                LlmProviderRecord::query()->where('is_default', true)->update(['is_default' => false]);
            }

            return LlmProviderRecord::query()->create([
                'slug' => $validated['slug'],
                'name' => $validated['name'],
                'driver' => $validated['driver'],
                'base_url' => $validated['base_url'] ?? null,
                'api_key_encrypted' => filled($validated['api_key'] ?? null) ? $validated['api_key'] : null,
                'models' => array_values($validated['models'] ?? []),
                'default_model' => $validated['default_model'] ?? null,
                'is_enabled' => $isDefault || (bool) ($validated['is_enabled'] ?? false),
                'is_default' => $isDefault,
                'timeout' => (int) ($validated['timeout'] ?? 60),
            ]);
        });

        $this->registry->flush();

        return response()->json(['data' => $this->payload($provider)], 201);
    }

    public function update(Request $request, LlmProviderRecord $provider): JsonResponse
    {
        $validated = $request->validate($this->rules($provider));

        if (isset($validated['slug']) && $validated['slug'] !== $provider->slug) {
            throw ValidationException::withMessages(['slug' => ['Slug провайдера неизменяем.']]);
        }

        if (isset($validated['driver']) && $validated['driver'] !== $provider->driver) {
            throw ValidationException::withMessages(['driver' => ['Драйвер провайдера неизменяем.']]);
        }

        $this->assertBaseUrl($provider->driver, array_key_exists('base_url', $validated) ? $validated['base_url'] : $provider->base_url);

        if ($provider->is_default && array_key_exists('is_default', $validated) && $validated['is_default'] !== null && ! $validated['is_default']) {
            throw ValidationException::withMessages(['is_default' => ['Сначала назначьте другой дефолтный провайдер.']]);
        }

        if ($provider->is_default && array_key_exists('is_enabled', $validated) && $validated['is_enabled'] !== null && ! $validated['is_enabled']) {
            throw ValidationException::withMessages(['is_enabled' => ['Нельзя выключить дефолтный провайдер.']]);
        }

        DB::transaction(function () use ($provider, $validated, $request): void {
            $attributes = [
                'name' => $validated['name'] ?? $provider->name,
                'base_url' => array_key_exists('base_url', $validated) ? $validated['base_url'] : $provider->base_url,
                'models' => (array_key_exists('models', $validated) && is_array($validated['models']))
                    ? array_values($validated['models'])
                    : $provider->models,
                'default_model' => array_key_exists('default_model', $validated) ? $validated['default_model'] : $provider->default_model,
                'timeout' => (array_key_exists('timeout', $validated) && $validated['timeout'] !== null)
                    ? (int) $validated['timeout']
                    : $provider->timeout,
                'is_enabled' => (array_key_exists('is_enabled', $validated) && $validated['is_enabled'] !== null)
                    ? (bool) $validated['is_enabled']
                    : $provider->is_enabled,
            ];

            // Пустой api_key = оставить прежний (секрет не отображается в UI)
            if ($request->filled('api_key')) {
                $attributes['api_key_encrypted'] = $validated['api_key'];
            }

            if (array_key_exists('is_default', $validated) && $validated['is_default'] === true) {
                LlmProviderRecord::query()->where('is_default', true)->update(['is_default' => false]);
                $attributes['is_default'] = true;
                $attributes['is_enabled'] = true;
            }

            $provider->update($attributes);
        });

        $this->registry->flush();

        return response()->json(['data' => $this->payload($provider->fresh())]);
    }

    public function destroy(LlmProviderRecord $provider): JsonResponse
    {
        if ($provider->is_default) {
            throw ValidationException::withMessages(['provider' => ['Сначала назначьте другой дефолтный провайдер.']]);
        }

        $provider->delete();
        $this->registry->flush();

        return response()->json(['data' => ['deleted' => true, 'id' => $provider->id]]);
    }

    public function toggle(LlmProviderRecord $provider): JsonResponse
    {
        if ($provider->is_default && $provider->is_enabled) {
            throw ValidationException::withMessages(['provider' => ['Нельзя выключить дефолтный провайдер.']]);
        }

        $provider->update(['is_enabled' => ! $provider->is_enabled]);
        $this->registry->flush();

        return response()->json(['data' => $this->payload($provider->fresh())]);
    }

    public function setDefault(LlmProviderRecord $provider): JsonResponse
    {
        if (! $provider->is_enabled) {
            throw ValidationException::withMessages(['provider' => ['Дефолтным можно назначить только включённого провайдера.']]);
        }

        DB::transaction(function () use ($provider): void {
            LlmProviderRecord::query()->where('is_default', true)->update(['is_default' => false]);
            $provider->update(['is_default' => true]);
        });

        $this->registry->flush();

        return response()->json(['data' => $this->payload($provider->fresh())]);
    }

    public function ping(LlmProviderRecord $provider): JsonResponse
    {
        return response()->json(['data' => $this->ping->ping($provider)]);
    }

    public function clearCache(): JsonResponse
    {
        $this->registry->flush();

        return response()->json(['data' => ['cleared' => true]]);
    }

    private function assertBaseUrl(string $driver, ?string $baseUrl): void
    {
        if ($baseUrl === null || $baseUrl === '') {
            if ($driver === 'openai_compatible') {
                throw ValidationException::withMessages(['base_url' => ['Для драйвера openai_compatible укажите base_url.']]);
            }

            return;
        }

        $parts = parse_url($baseUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages(['base_url' => ['base_url должен быть http(s)-URL.']]);
        }

        if ($this->isBlockedHost($host)) {
            throw ValidationException::withMessages(['base_url' => ['base_url указывает на внутренний или локальный адрес.']]);
        }
    }

    /** SSRF-защита: запрет loopback/link-local/private/reserved адресов и локальных имён. */
    private function isBlockedHost(string $host): bool
    {
        if (in_array($host, ['localhost', 'localhost.localdomain'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false; // доменное имя — резолв на этапе запроса не выполняем (детерминизм)
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /** @return array<string, mixed> */
    private function rules(?LlmProviderRecord $provider = null): array
    {
        return [
            'slug' => [
                $provider === null ? 'required' : 'sometimes',
                'string', 'max:40', 'regex:/^[a-z0-9][a-z0-9-]*$/',
                $provider === null
                    ? Rule::unique('llm_providers', 'slug')
                    : Rule::unique('llm_providers', 'slug')->ignore($provider->id),
            ],
            'name' => [$provider === null ? 'required' : 'sometimes', 'string', 'max:80'],
            'driver' => [$provider === null ? 'required' : 'sometimes', 'string', Rule::in(ProviderRegistry::DRIVERS)],
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'models' => ['nullable', 'array', 'max:50'],
            'models.*' => ['string', 'max:60'],
            'default_model' => ['nullable', 'string', 'max:60'],
            'timeout' => ['nullable', 'integer', 'min:5', 'max:300'],
            'is_enabled' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    private function payload(LlmProviderRecord $provider): array
    {
        return [
            'id' => $provider->id,
            'slug' => $provider->slug,
            'name' => $provider->name,
            'driver' => $provider->driver,
            'base_url' => $provider->base_url,
            'models' => $provider->models,
            'default_model' => $provider->default_model,
            'is_enabled' => $provider->is_enabled,
            'is_default' => $provider->is_default,
            'timeout' => $provider->timeout,
            'has_api_key' => $provider->has_api_key,
            'updated_at' => $provider->updated_at?->toIso8601String(),
        ];
    }
}
