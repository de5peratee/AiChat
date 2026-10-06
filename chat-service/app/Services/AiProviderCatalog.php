<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Каталог доступных LLM-провайдеров: читается из ai-orchestrator
 * и кешируется 30 c для быстрого подхвата выключения в бекофисе.
 * Выключенный провайдер здесь отсутствует,
 * поэтому выбор пользователя автоматически сбрасывается на дефолтный.
 */
final class AiProviderCatalog
{
    private const CACHE_KEY = 'ai:providers';

    private const CACHE_TTL = 30;

    /** @return array<int, array<string, mixed>> */
    public function catalog(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            try {
                $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                    ->timeout(3)
                    ->acceptJson()
                    ->get(rtrim((string) config('services.ai_url'), '/').'/api/v1/internal/providers/available');

                return $response->successful() ? (array) $response->json('data', []) : [];
            } catch (Throwable $e) {
                Log::warning('ai.providers_unavailable', ['error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** @return list<string> */
    public function slugs(): array
    {
        return array_values(array_map(
            static fn (array $provider): string => (string) $provider['slug'],
            $this->catalog(),
        ));
    }

    public function isEnabled(?string $slug): bool
    {
        return $slug !== null && $slug !== '' && in_array($slug, $this->slugs(), true);
    }

    public function defaultSlug(): ?string
    {
        foreach ($this->catalog() as $provider) {
            if (($provider['is_default'] ?? false) === true) {
                return (string) $provider['slug'];
            }
        }

        return null;
    }

    /** Эффективный провайдер: выбранный (если доступен) или дефолтный. */
    public function effective(?string $slug): ?string
    {
        return $this->isEnabled($slug) ? $slug : $this->defaultSlug();
    }

    /**
     * Провайдер, обслуживающий модель. Провайдер скрыт от пользователя —
     * фронт шлёт только модель, а мы подбираем, кто её отдаёт (дефолтный в приоритете).
     */
    public function providerForModel(?string $model): ?string
    {
        if ($model === null || $model === '') {
            return null;
        }

        $fallback = null;
        foreach ($this->catalog() as $provider) {
            if (! in_array($model, (array) ($provider['models'] ?? []), true)) {
                continue;
            }
            if (($provider['is_default'] ?? false) === true) {
                return (string) $provider['slug'];
            }
            $fallback ??= (string) $provider['slug'];
        }

        return $fallback;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
