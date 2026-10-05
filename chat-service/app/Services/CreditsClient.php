<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Клиент кредитов ai-orchestrator (TICKET-023): списание 1/сообщение, не блокирует чат. */
final class CreditsClient
{
    public function spendMessage(int $userId, Message $message): void
    {
        try {
            Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
                ->timeout(3)
                ->post(rtrim((string) config('services.ai_url'), '/').'/api/v1/internal/credits/spend', [
                    'user_id' => $userId,
                    'delta' => -1,
                    'reason' => 'message',
                    'ref_type' => 'message',
                    'ref_id' => $message->id,
                ]);
        } catch (\Throwable $e) {
            Log::warning('chat.credits_spend_failed', ['user' => $userId, 'error' => $e->getMessage()]);
        }
    }
}
