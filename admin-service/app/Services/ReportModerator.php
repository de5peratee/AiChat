<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Модерация жалоб из админки: доменная логика (порог скрытия) живёт в chat-service,
 * поэтому action вызывает его internal-ручку, а не правит таблицы напрямую.
 */
final class ReportModerator
{
    public function moderate(int $reportId, string $status): void
    {
        if (! in_array($status, ['approved', 'rejected'], true)) {
            throw new RuntimeException("Недопустимый статус: {$status}");
        }

        $response = Http::withHeaders(['X-Internal-Token' => (string) config('services.internal_secret')])
            ->timeout(5)
            ->post(rtrim((string) config('services.chat_url'), '/')."/api/v1/internal/reports/{$reportId}/moderate", [
                'status' => $status,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('chat-service недоступен (HTTP '.$response->status().')');
        }
    }
}
