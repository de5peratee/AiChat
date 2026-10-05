<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Честный 429 при исчерпании дневного лимита Free — ДО генерации (TICKET-023). */
final class DailyLimitExceededException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('Daily message limit exceeded.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => sprintf(
                'Дневной лимит Free (%d сообщений, обе стороны) исчерпан. Pro — без ограничений.',
                (int) config('moderation.free_daily_messages'),
            ),
            'code' => 'DAILY_LIMIT_EXCEEDED',
        ], 429)->header('Retry-After', (string) $this->retryAfter);
    }
}
