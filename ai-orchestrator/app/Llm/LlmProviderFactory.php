<?php

declare(strict_types=1);

namespace App\Llm;

use App\Models\LlmProvider as LlmProviderRecord;
use InvalidArgumentException;

/**
 * Выбор провайдера: сначала рантайм-реестр (TICKET-025), если он пуст — env AI_PROVIDER (TICKET-014).
 * Новый драйвер = класс + строка в DRIVERS фабрики, job'ы и сервисы не меняются.
 */
final class LlmProviderFactory
{
    /** @var list<string> */
    public const DRIVERS = ProviderRegistry::DRIVERS;

    public function __construct(private readonly ProviderRegistry $registry) {}

    /**
     * @param  string|null  $provider  slug записи реестра; null — дефолт реестра или env
     */
    public function create(?string $provider = null): LlmProvider
    {
        $record = $provider !== null
            ? $this->registry->findBySlug($provider)
            : $this->registry->defaultRecord();

        if ($record instanceof LlmProviderRecord && $record->is_enabled) {
            return $this->createFromRecord($record);
        }

        if ($provider !== null && $this->registry->hasAny()) {
            throw new InvalidArgumentException('Disabled or unknown AI provider: '.$provider);
        }

        return $this->createFromEnv($provider);
    }

    /** Провайдер по slug с фолбэком на дефолт/окружение (гарантия «сброса на дефолт»). */
    public function createOrDefault(?string $slug): LlmProvider
    {
        if ($slug !== null && $slug !== '') {
            $record = $this->registry->findBySlug($slug);

            if ($record instanceof LlmProviderRecord && $record->is_enabled) {
                return $this->createFromRecord($record);
            }
        }

        $default = $this->registry->defaultRecord();

        if ($default instanceof LlmProviderRecord) {
            return $this->createFromRecord($default);
        }

        return $this->createFromEnv(null);
    }

    /** Провайдер строго по записи реестра (ping и явные вызовы, без env-фолбэка). */
    public function createFromRecord(LlmProviderRecord $record): LlmProvider
    {
        return match ($record->driver) {
            'openai' => new OpenAiProvider(
                (string) $record->api_key_encrypted,
                $record->base_url ?: (string) config('ai.base_url'),
                $record->slug,
            ),
            'openai_compatible' => new OpenAiProvider(
                (string) $record->api_key_encrypted,
                (string) ($record->base_url ?? ''),
                $record->slug,
            ),
            'ollama' => new OllamaProvider($record->base_url ?: (string) config('ai.ollama_url')),
            'fake' => new FakeProvider,
            default => throw new InvalidArgumentException('Unsupported AI driver: '.$record->driver),
        };
    }

    private function createFromEnv(?string $provider): LlmProvider
    {
        return match ($provider ?? (string) config('ai.provider')) {
            'openai' => new OpenAiProvider((string) config('ai.api_key'), (string) config('ai.base_url')),
            'ollama' => new OllamaProvider((string) config('ai.ollama_url')),
            'anthropic' => new AnthropicProvider((string) config('ai.api_key')),
            'fake' => new FakeProvider,
            default => throw new InvalidArgumentException('Unknown AI provider: '.$provider),
        };
    }
}
