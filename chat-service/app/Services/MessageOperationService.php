<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\MessageOperationUpdated;
use App\Models\MessageOperation;
use Illuminate\Support\Str;

/**
 * Жизненный цикл асинхронных операций над сообщениями (TICKET-028).
 * start() идемпотентен по operation_id: повторный запрос не плодит операции.
 */
final class MessageOperationService
{
    /** @param array<string, mixed> $payload */
    public function start(int $chatId, string $type, ?int $messageId = null, array $payload = [], ?string $operationId = null): MessageOperation
    {
        if ($operationId !== null) {
            $existing = MessageOperation::query()->where('operation_id', $operationId)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        return MessageOperation::query()->create([
            'operation_id' => $operationId ?? (string) Str::uuid(),
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'type' => $type,
            'status' => MessageOperation::STATUS_QUEUED,
            'payload' => $payload,
            'attempts' => 0,
            'created_at' => now(),
        ]);
    }

    public function markRunning(MessageOperation $operation): void
    {
        $operation->update([
            'status' => MessageOperation::STATUS_RUNNING,
            'attempts' => $operation->attempts + 1,
            'updated_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $result */
    public function markDone(MessageOperation $operation, array $result = []): void
    {
        $operation->update([
            'status' => MessageOperation::STATUS_DONE,
            'result' => $result,
            'error' => null,
            'updated_at' => now(),
        ]);

        $this->broadcast($operation);
    }

    public function markFailed(MessageOperation $operation, string $error): void
    {
        $operation->update([
            'status' => MessageOperation::STATUS_FAILED,
            'error' => mb_strimwidth($error, 0, 1000, '…'),
            'updated_at' => now(),
        ]);

        $this->broadcast($operation);
    }

    public function markFailedById(int $id, string $error): void
    {
        $operation = MessageOperation::query()->find($id);

        if ($operation !== null) {
            $this->markFailed($operation, $error);
        }
    }

    private function broadcast(MessageOperation $operation): void
    {
        broadcast(new MessageOperationUpdated($operation->refresh()));
    }
}
