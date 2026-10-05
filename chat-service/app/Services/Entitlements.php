<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Права пользователя по плану (TICKET-031): единая матрица приходит из auth-service
 * в payload внутреннего users-эндпоинта; при недоступности — консервативный free.
 */
final class Entitlements
{
    public function __construct(private readonly AuthClient $auth) {}

    /** @return array<string, mixed> */
    public function for(int $userId): array
    {
        $user = $this->auth->user($userId);
        $entitlements = $user['entitlements'] ?? null;

        if (is_array($entitlements)) {
            return $entitlements;
        }

        return [
            'plan' => (string) ($user['plan'] ?? 'free'),
            'daily_messages' => (int) config('moderation.free_daily_messages'),
            'worlds' => 3,
            'recent_context' => (int) config('context.recent_limit_free'),
            'pins' => 10,
            'providers' => 'default',
            'custom_prompts' => false,
            'voice' => true,
        ];
    }

    public function dailyMessageLimit(int $userId): ?int
    {
        $limit = $this->for($userId)['daily_messages'] ?? null;

        return $limit === null ? null : (int) $limit;
    }

    public function recentContextLimit(int $userId): int
    {
        return (int) ($this->for($userId)['recent_context'] ?? config('context.recent_limit'));
    }

    public function pinsLimit(int $userId): int
    {
        return (int) ($this->for($userId)['pins'] ?? 30);
    }

    public function allowsAllProviders(int $userId): bool
    {
        return ($this->for($userId)['providers'] ?? 'default') === 'all';
    }

    public function allowsCustomPrompts(int $userId): bool
    {
        return (bool) ($this->for($userId)['custom_prompts'] ?? false);
    }
}
