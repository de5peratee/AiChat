<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageOperation;
use App\Services\ChatPresenter;
use App\Services\MessageOperationService;
use App\Services\WorldClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Асинхронный форк чата от сообщения (TICKET-028): идемпотентен по операции,
 * статус наблюдаем через message_operations + событие message.operation.updated.
 */
final class ForkMessageOperation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(private readonly int $operationId) {}

    public function handle(MessageOperationService $operations, WorldClient $worlds, ChatPresenter $presenter): void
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

            $source = $message->chat;
            if ($source === null) {
                throw new RuntimeException('Чат не найден');
            }

            $userId = (int) ($operation->payload['user_id'] ?? $source->user_id);
            $chat = $this->fork($source, $message, $userId);

            $worlds->chatsCount($chat->world_id, 1);

            $operations->markDone($operation, [
                'chat_id' => $chat->id,
                'title' => $chat->title,
                'chat' => $presenter->present($chat),
            ]);
        } catch (Throwable $e) {
            $operations->markFailed($operation, $e->getMessage());

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        app(MessageOperationService::class)->markFailedById($this->operationId, $e->getMessage());
    }

    private function fork(Chat $source, Message $message, int $userId): Chat
    {
        $messages = $source->messages()
            ->where('id', '<=', $message->id)
            ->whereNotIn('status', ['superseded'])
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use ($source, $messages, $userId): Chat {
            $copy = Chat::create([
                'user_id' => $userId,
                'world_id' => $source->world_id,
                'persona_id' => $source->persona_id,
                'prompt_template_id' => $source->prompt_template_id,
                'title' => mb_substr('Форк: '.$source->title, 0, 150),
                'current_location_id' => $source->current_location_id,
                'prompt_snapshot' => $source->prompt_snapshot,
                'settings' => $source->settings,
                'last_message_at' => now(),
            ]);

            /** @var array<int, int> $idMap */
            $idMap = [];
            foreach ($messages as $row) {
                $messageCopy = $copy->messages()->create([
                    'role' => $row->role,
                    'content' => $row->content,
                    'parent_id' => $row->parent_id !== null ? ($idMap[$row->parent_id] ?? null) : null,
                    'variant_index' => $row->variant_index,
                    'status' => $row->status,
                    'model_used' => $row->model_used,
                    'client_message_id' => (string) Str::uuid(),
                ]);
                $idMap[$row->id] = $messageCopy->id;
            }

            return $copy;
        });
    }
}
