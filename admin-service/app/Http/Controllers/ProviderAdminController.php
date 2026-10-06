<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAdmin;
use App\Services\AdminActivityLogger;
use App\Services\ProviderAdminClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Управление реестром AI-провайдеров из бекофиса.
 * Действия транслируются в internal API ai-orchestrator — секреты не хранятся в admin_db.
 */
final class ProviderAdminController extends Controller
{
    use AuthorizesAdmin;

    /** @var list<string> */
    private const DRIVERS = ['openai', 'openai_compatible', 'ollama', 'fake'];

    public function __construct(
        private readonly ProviderAdminClient $client,
        private readonly AdminActivityLogger $logger,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $payload = $this->payload($request, isCreate: true);

        try {
            $provider = $this->client->create($payload);
        } catch (Throwable $e) {
            return $this->toast('Не удалось добавить провайдера: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_created', "Добавлен AI-провайдер «{$provider['slug']}»", meta: [
            'slug' => $provider['slug'] ?? null,
            'driver' => $provider['driver'] ?? null,
        ]);

        return $this->toast("Провайдер «{$provider['name']}» добавлен");
    }

    public function update(Request $request, int $provider): RedirectResponse
    {
        $this->requireSuperAdmin($request);
        $payload = $this->payload($request, isCreate: false);

        try {
            $updated = $this->client->update($provider, $payload);
        } catch (Throwable $e) {
            return $this->toast('Не удалось сохранить провайдера: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_updated', "Изменён AI-провайдер «{$updated['slug']}»", meta: [
            'slug' => $updated['slug'] ?? null,
        ]);

        return $this->toast("Провайдер «{$updated['name']}» сохранён");
    }

    public function toggle(Request $request, int $provider): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        try {
            $toggled = $this->client->toggle($provider);
        } catch (Throwable $e) {
            return $this->toast('Не удалось переключить: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_toggled', "AI-провайдер «{$toggled['slug']}» ".($toggled['is_enabled'] ? 'включён' : 'выключен'), meta: [
            'slug' => $toggled['slug'] ?? null,
            'is_enabled' => $toggled['is_enabled'] ?? null,
        ]);

        if (! ($toggled['is_enabled'] ?? true)) {
            $reset = $this->client->resetChats((string) ($toggled['slug'] ?? ''));
            if ($reset > 0) {
                return $this->toast("Провайдер «{$toggled['name']}» выключен — {$reset} чатов переведены на базовый");
            }
        }

        return $this->toast($toggled['is_enabled']
            ? "Провайдер «{$toggled['name']}» включён"
            : "Провайдер «{$toggled['name']}» выключен");
    }

    public function setDefault(Request $request, int $provider): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        try {
            $updated = $this->client->setDefault($provider);
        } catch (Throwable $e) {
            return $this->toast('Не удалось назначить дефолт: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_default', "AI-провайдер «{$updated['slug']}» назначен дефолтным", meta: [
            'slug' => $updated['slug'] ?? null,
        ]);

        return $this->toast("Провайдер «{$updated['name']}» назначен дефолтным");
    }

    public function ping(Request $request, int $provider): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        try {
            $result = $this->client->ping($provider);
        } catch (Throwable $e) {
            return $this->toast('Пинг не удался: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_pinged', "Пинг AI-провайдера #{$provider}: ".($result['ok'] ? 'ok' : 'ошибка'), meta: [
            'provider_id' => $provider,
            'ok' => $result['ok'],
            'latency_ms' => $result['latency_ms'],
        ]);

        if (! ($result['ok'] ?? false)) {
            return $this->toast('Пинг не удался: '.($result['error'] ?? 'неизвестная ошибка'), 'error');
        }

        return $this->toast("Пинг ok: {$result['latency_ms']} мс (модель {$result['model']})");
    }

    public function destroy(Request $request, int $provider): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        try {
            $this->client->delete($provider);
        } catch (Throwable $e) {
            return $this->toast('Не удалось удалить: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_provider_deleted', "Удалён AI-провайдер #{$provider}", meta: ['provider_id' => $provider]);

        return $this->toast('Провайдер удалён');
    }

    public function clearCache(Request $request): RedirectResponse
    {
        $this->requireSuperAdmin($request);

        try {
            $this->client->clearCache();
        } catch (Throwable $e) {
            return $this->toast('Не удалось очистить кеш реестра: '.$e->getMessage(), 'error');
        }

        $this->logger->log('ai_providers_cache_cleared', 'Очищен кеш реестра AI-провайдеров');

        return $this->toast('Кеш реестра провайдеров очищен');
    }

    /** @return array<string, mixed> */
    private function payload(Request $request, bool $isCreate): array
    {
        $validated = $request->validate($this->rules($isCreate));

        $validated['models'] = $this->parseModels($validated['models'] ?? null);

        return array_filter(
            $validated,
            static fn (mixed $value, string $key): bool => $value !== null || in_array($key, ['base_url', 'default_model', 'models'], true),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** @return list<string> */
    private function parseModels(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            static fn (string $model): bool => $model !== '',
        ));
    }

    /** @return array<string, mixed> */
    private function rules(bool $isCreate): array
    {
        $rules = [
            'slug' => [
                $isCreate ? 'required' : 'sometimes',
                'string', 'max:40', 'regex:/^[a-z0-9][a-z0-9-]*$/',
            ],
            'name' => ['required', 'string', 'max:80'],
            'driver' => [$isCreate ? 'required' : 'sometimes', 'string', Rule::in(self::DRIVERS)],
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'models' => ['nullable', 'string', 'max:1000'],
            'default_model' => ['nullable', 'string', 'max:60'],
            'timeout' => ['nullable', 'integer', 'min:5', 'max:300'],
            'is_enabled' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];

        return $rules;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        return back()->with('toast', ['type' => $type, 'message' => $message]);
    }
}
