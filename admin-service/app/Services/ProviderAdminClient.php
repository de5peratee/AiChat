<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Клиент internal admin-API реестра провайдеров ai-orchestrator.
 * Токены шифруются ключом ai-orchestrator и через admin-service не проходят в открытом виде на чтение.
 */
final class ProviderAdminClient
{
    /** @return array<int, array<string, mixed>> */
    public function list(): array
    {
        return $this->data($this->request()->get($this->url('/api/v1/internal/admin/providers')));
    }

    /** @param array<string, mixed> $payload */
    public function create(array $payload): array
    {
        return $this->data($this->request()->post($this->url('/api/v1/internal/admin/providers'), $payload));
    }

    /** @param array<string, mixed> $payload */
    public function update(int $id, array $payload): array
    {
        return $this->data($this->request()->patch($this->url("/api/v1/internal/admin/providers/{$id}"), $payload));
    }

    public function delete(int $id): void
    {
        $this->data($this->request()->delete($this->url("/api/v1/internal/admin/providers/{$id}")));
    }

    public function toggle(int $id): array
    {
        return $this->data($this->request()->post($this->url("/api/v1/internal/admin/providers/{$id}/toggle")));
    }

    public function setDefault(int $id): array
    {
        return $this->data($this->request()->post($this->url("/api/v1/internal/admin/providers/{$id}/set-default")));
    }

    /** @return array{ok: bool, latency_ms: int, model: string, error: ?string} */
    public function ping(int $id): array
    {
        return $this->data($this->request(timeout: 15)->post($this->url("/api/v1/internal/admin/providers/{$id}/ping")));
    }

    public function clearCache(): void
    {
        $this->data($this->request()->post($this->url('/api/v1/internal/admin/providers/cache/clear')));
    }

    public function resetChats(string $disabledSlug, ?string $defaultSlug = null): int
    {
        try {
            $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                ->timeout(10)
                ->acceptJson()
                ->post(
                    rtrim((string) config('services.chat_url'), '/').'/api/v1/internal/providers/reset',
                    ['disabled_slug' => $disabledSlug, 'default_slug' => $defaultSlug]
                );
            if ($response->successful()) {
                return (int) $response->json('data.reset', 0);
            }
        } catch (Throwable) {
        }

        return 0;
    }

    private function request(int $timeout = 5): PendingRequest
    {
        return Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
            ->timeout($timeout)
            ->acceptJson();
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.ai_url'), '/').$path;
    }

    /** @return array<string, mixed> */
    private function data(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        try {
            return (array) $response->json('data', []);
        } catch (Throwable $e) {
            throw new RuntimeException('Некорректный ответ AI-сервиса: '.$e->getMessage());
        }
    }

    private function errorMessage(Response $response): string
    {
        $errors = $response->json('errors');
        if (is_array($errors)) {
            $first = collect($errors)->flatten()->first();
            if (is_string($first) && $first !== '') {
                return $first;
            }
        }

        $message = $response->json('message');

        return is_string($message) && $message !== ''
            ? $message
            : 'AI-сервис недоступен (HTTP '.$response->status().')';
    }
}
