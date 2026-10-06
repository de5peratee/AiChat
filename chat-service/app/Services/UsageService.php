<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;

/**
 * Дневной лимит Free-плана: считаются ОБЕ стороны (как SpicyChat),
 * проверка ДО генерации — честный 429 с Retry-After, без обрыва ответа mid-sentence.
 */
final class UsageService
{
    public function __construct(
        private readonly AuthClient $auth,
        private readonly Entitlements $entitlements,
    ) {}

    /** @return array{used: int, limit: int|null, plan: string, retry_after: int|null} */
    public function usage(int $userId): array
    {
        $plan = $this->auth->user($userId)['plan'] ?? 'free';
        // withTrashed: удаление своих сообщений не должно обнулять дневной лимит.
        $used = Message::withTrashed()
            ->join('chats', 'chats.id', '=', 'messages.chat_id')
            ->where('chats.user_id', $userId)
            ->whereIn('messages.role', ['user', 'assistant'])
            ->where('messages.created_at', '>=', now()->startOfDay())
            ->count();

        $limit = $this->entitlements->dailyMessageLimit($userId);

        return [
            'used' => $used,
            'limit' => $limit,
            'plan' => $plan,
            'retry_after' => $limit !== null && $used >= $limit ? (int) now()->diffInSeconds(now()->endOfDay()) : null,
        ];
    }

    public function exceeded(int $userId): ?int
    {
        $usage = $this->usage($userId);

        return $usage['retry_after'];
    }
}
