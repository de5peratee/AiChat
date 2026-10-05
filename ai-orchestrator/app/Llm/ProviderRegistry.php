<?php

declare(strict_types=1);

namespace App\Llm;

use App\Models\LlmProvider as LlmProviderRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Реестр провайдеров (TICKET-025): каталог для API/фронта кешируется без секретов,
 * полные записи (с расшифрованным токеном) читаются из БД в момент вызова провайдера.
 * Если таблицы ещё нет (первый деплой/тесты) — работаем как раньше: пустой реестр и env-фолбэк.
 */
final class ProviderRegistry
{
    public const CACHE_KEY = 'providers:catalog';

    /** Реализованные контрактом драйверы: неизвестные нельзя создать/включить. */
    public const DRIVERS = ['openai', 'openai_compatible', 'ollama', 'fake'];

    /** @return array<int, array<string, mixed>> безопасные для API записи (default первым) */
    public function catalog(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, fn (): array => $this->queryCatalog());
    }

    /** @return list<string> */
    public function enabledSlugs(): array
    {
        return array_values(array_map(
            static fn (array $row): string => (string) $row['slug'],
            $this->catalog(),
        ));
    }

    public function defaultSlug(): ?string
    {
        foreach ($this->catalog() as $row) {
            if ($row['is_default'] === true) {
                return (string) $row['slug'];
            }
        }

        return null;
    }

    public function hasAny(): bool
    {
        return $this->catalog() !== [];
    }

    /** Полная запись для вызова (секрет расшифровывается cast'ом в момент чтения). */
    public function findBySlug(string $slug): ?LlmProviderRecord
    {
        return $this->query(fn (): ?LlmProviderRecord => LlmProviderRecord::query()->where('slug', $slug)->first());
    }

    public function defaultRecord(): ?LlmProviderRecord
    {
        return $this->query(fn (): ?LlmProviderRecord => LlmProviderRecord::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->first());
    }

    /** Включённый провайдер по slug, иначе — дефолтный (гарантия сброса на дефолт). */
    public function resolve(?string $slug): ?LlmProviderRecord
    {
        if ($slug !== null) {
            $record = $this->findBySlug($slug);

            if ($record instanceof LlmProviderRecord && $record->is_enabled) {
                return $record;
            }
        }

        return $this->defaultRecord();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<int, array<string, mixed>> */
    private function queryCatalog(): array
    {
        return $this->query(fn (): array => LlmProviderRecord::query()
            ->where('is_enabled', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->map(static fn (LlmProviderRecord $provider): array => [
                'id' => $provider->id,
                'slug' => $provider->slug,
                'name' => $provider->name,
                'driver' => $provider->driver,
                'base_url' => $provider->base_url,
                'models' => $provider->models,
                'default_model' => $provider->default_model,
                'timeout' => $provider->timeout,
                'is_default' => $provider->is_default,
                'has_api_key' => $provider->has_api_key,
            ])
            ->all()) ?? [];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T|null
     */
    private function query(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            Log::warning('providers.registry_unavailable', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
