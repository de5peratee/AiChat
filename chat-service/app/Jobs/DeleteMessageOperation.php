<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Message;
use App\Models\MessageOperation;
use App\Services\MessageOperationService;
use App\Services\MessageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Throwable;

/**
 * Асинхронное удаление сообщения (TICKET-028): supersede последующих + soft-delete,
 * статус наблюдаем через message_operations.
 */
final class DeleteMessageOperation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(private readonly int $operationId) {}

    public function handle(MessageOperationService $operations, MessageService $messages): void
    {
        $operation = MessageOperation::query()->find($this->operationId);
        if ($operation === null || in_array($operation->status, [MessageOperation::STATUS_DONE, MessageOperation::STATUS_FAILED], true)) {
            return;
        }

        $operations->markRunning($operation);

        try {
            $message = $operation->message_id !== null ? Message::query()->find($operation->message_id) : null;
            if ($message === null) {
                throw new RuntimeException('Сообщение не найдено');
            }

            $chat = $message->chat;
            if ($chat === null) {
                throw new RuntimeException('Чат не найден');
            }

            $messageId = $message->id;
            $messages->delete($chat, $message);

            $operations->markDone($operation, ['deleted_message_id' => $messageId]);
        } catch (Throwable $e) {
            $operations->markFailed($operation, $e->getMessage());

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        app(MessageOperationService::class)->markFailedById($this->operationId, $e->getMessage());
    }
}
