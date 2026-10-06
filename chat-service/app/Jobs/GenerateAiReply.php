<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\MessageChunk;
use App\Events\MessageCompleted;
use App\Llm\LlmClient;
use App\Models\Chat;
use App\Models\Message;
use App\Models\MessageOperation;
use App\Services\AiProviderCatalog;
use App\Services\ChatContextBuilder;
use App\Services\MessageOperationService;
use App\Streaming\StreamChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Главный job генерации ответа:
 * контекст → стрим LLM → чанки в StreamChannel + broadcast → сохранение ассистента →
 * триггеры DetectLocation (016) и SummarizeChat (017).
 *
 * Цепочка: генерации одного чата строго последовательны (Redis-лок gen:{chatId}),
 * поэтому сообщение, отправленное во время стрима, дождётся своей очереди.
 */
final class GenerateAiReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** Дольше воркерского timeout=60: LLM-стрим может идти минутами (иначе job убивается и дублирует вариант). */
    public int $timeout = 300;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $chatId,
        public readonly int $userMessageId,
        public readonly ?int $regenerateOfId = null,
        public readonly ?int $operationId = null,
    ) {
        $this->onQueue('ai-replies');
    }

    public function handle(ChatContextBuilder $builder, LlmClient $llm, StreamChannel $channel): void
    {
        $operation = $this->operationId !== null ? MessageOperation::query()->find($this->operationId) : null;
        if ($operation !== null) {
            if (in_array($operation->status, [MessageOperation::STATUS_DONE, MessageOperation::STATUS_FAILED], true)) {
                return;
            }
            app(MessageOperationService::class)->markRunning($operation);
        }

        $chat = Chat::find($this->chatId);
        $userMessage = Message::find($this->userMessageId);
        if ($chat === null || $userMessage === null) {
            if ($operation !== null) {
                app(MessageOperationService::class)->markFailed($operation, 'Чат или сообщение не найдены');
            }

            return;
        }

        Cache::lock("gen:{$chat->id}", 180)->block(180, function () use ($chat, $userMessage, $builder, $llm, $channel): void {
            $this->generate($chat, $userMessage, $builder, $llm, $channel);
        });
    }

    public function failed(Throwable $e): void
    {
        Log::error('GenerateAiReply failed', [
            'chat_id' => $this->chatId,
            'message_id' => $this->userMessageId,
            'error' => $e->getMessage(),
        ]);

        if ($this->operationId !== null) {
            app(MessageOperationService::class)->markFailedById($this->operationId, $e->getMessage());
        }
    }

    private function generate(Chat $chat, Message $userMessage, ChatContextBuilder $builder, LlmClient $llm, StreamChannel $channel): void
    {
        $regenerating = $this->regenerateOfId !== null;
        $target = $regenerating ? Message::find($this->regenerateOfId) : null;

        // Stop нажали до старта (сообщение ждало очередь/лок): не генерируем и корректно
        // завершаем поток. Флаг гасим здесь, чтобы он не «съел» следующую генерацию.
        if ($this->stopRequested($chat->id)) {
            Cache::forget("stop:{$chat->id}");
            $this->markOperationDone(['stopped' => true]);
            $channel->push($userMessage->client_message_id, '[DONE]');

            return;
        }

        // Идемпотентность: повторный job по тому же сообщению не плодит дубли
        if (! $regenerating && Message::where('parent_id', $userMessage->id)
            ->whereNotIn('status', ['superseded', 'failed'])
            ->exists()) {
            $this->markOperationDone([]);

            return;
        }

        $parentId = $regenerating ? $target?->parent_id : $userMessage->id;
        if ($parentId === null) {
            $this->markOperationFailed('Не найден родительский ответ');

            return;
        }

        $messages = $builder->build($chat, $regenerating ? (int) $parentId : null);
        $options = $this->options($chat);
        $clientMessageId = $userMessage->client_message_id;

        $content = '';
        $failed = false;

        try {
            foreach ($llm->stream($messages, $options, [
                'purpose' => 'reply',
                'chat_id' => $chat->id,
                'message_id' => $userMessage->id,
                'user_id' => $chat->user_id,
            ]) as $delta) {
                if ($this->stopRequested($chat->id)) {
                    Cache::forget("stop:{$chat->id}");
                    $assistant = $this->saveAssistant($chat, (int) $parentId, $content, 'partial', $options['model']);
                    // Фиксируем операцию ДО broadcast: падение broadcast не должно приводить к повтору и дублю варианта.
                    $this->markOperationDone(['message_id' => $assistant->id, 'partial' => true]);
                    $channel->push($clientMessageId, '[DONE]');
                    broadcast(new MessageCompleted($chat->id, $this->payload($assistant), partial: true));

                    return;
                }

                $content .= $delta;
                $channel->push($clientMessageId, (string) json_encode(['delta' => $delta], JSON_UNESCAPED_UNICODE));
                broadcast(new MessageChunk($chat->id, $clientMessageId, $delta));
            }
        } catch (Throwable $e) {
            $failed = true;
            $assistant = $this->saveAssistant($chat, (int) $parentId, $content, 'failed', $options['model'], $e->getMessage());
            $channel->push($clientMessageId, '__ERROR__'.json_encode(['code' => 'llm_error', 'message' => $e->getMessage()]));
            broadcast(new MessageCompleted($chat->id, $this->payload($assistant)));
            Log::warning('GenerateAiReply stream failed', ['chat_id' => $chat->id, 'error' => $e->getMessage()]);
            $this->markOperationFailed($e->getMessage());
        }

        if ($failed) {
            return;
        }

        // Очистка возможного «позднего» stop, чтобы он не погасил следующую генерацию.
        Cache::forget("stop:{$chat->id}");

        $assistant = $this->saveAssistant($chat, (int) $parentId, $content, 'done', $options['model']);
        // Операция завершается до broadcast/channel — повтор job'ы не создаст второй вариант.
        $this->markOperationDone(['message_id' => $assistant->id]);
        $channel->push($clientMessageId, '[DONE]');
        $chat->update(['last_message_at' => now()]);
        broadcast(new MessageCompleted($chat->id, $this->payload($assistant)));

        if (! $regenerating) {
            $this->dispatchFollowUps($chat, $assistant);
        }
    }

    private function saveAssistant(Chat $chat, int $parentId, string $content, string $status, string $model, ?string $error = null): Message
    {
        // 0 — первый ответ на user-сообщение, далее 1,2… (свайпы). max+1 устойчив к выбору веток.
        $variantIndex = (int) Message::where('parent_id', $parentId)->max('variant_index') + 1;

        return $chat->messages()->create([
            'role' => 'assistant',
            'content' => $content === '' ? '…' : $content,
            'client_message_id' => (string) Str::uuid(),
            'status' => $status,
            'parent_id' => $parentId,
            'variant_index' => $variantIndex,
            'model_used' => $model,
            'tokens_out' => (int) ceil(mb_strlen($content) / 4),
            'error' => $error,
        ]);
    }

    private function dispatchFollowUps(Chat $chat, Message $assistant): void
    {
        $count = (int) Cache::increment("loccheck:{$chat->id}");
        if ($count % max(1, (int) config('services.location_check_every')) === 0) {
            DetectLocation::dispatch($chat->id, $assistant->id);
        }

        $sinceSummary = $chat->messages()->where('id', '>', (int) ($chat->summary_upto_message_id ?? 0))->count();
        if ($sinceSummary >= max(1, (int) config('services.summary_every'))) {
            SummarizeChat::dispatch($chat->id);
        }
    }

    /** @param array<string, mixed> $result */
    private function markOperationDone(array $result): void
    {
        if ($this->operationId === null) {
            return;
        }

        $operation = MessageOperation::query()->find($this->operationId);
        if ($operation !== null) {
            app(MessageOperationService::class)->markDone($operation, $result);
        }
    }

    private function markOperationFailed(string $error): void
    {
        if ($this->operationId !== null) {
            app(MessageOperationService::class)->markFailedById($this->operationId, $error);
        }
    }

    /**
     * Stop-флаг пользователя (обёртка, чтобы статанализ не считал повторный Cache::get неизменным).
     *
     * @phpstan-impure
     */
    private function stopRequested(int $chatId): bool
    {
        return (bool) Cache::get("stop:{$chatId}");
    }

    /** @return array<string, mixed> */
    private function options(Chat $chat): array
    {
        $params = (array) ($chat->prompt_snapshot['params'] ?? []);

        return [
            'model' => (string) ($params['model'] ?? config('services.ai_model_default')),
            'temperature' => (float) ($params['temperature'] ?? 0.8),
            'top_p' => (float) ($params['top_p'] ?? 1.0),
            'max_tokens' => (int) ($params['max_tokens'] ?? 1024),
            'provider' => $this->resolveProvider($chat),
        ];
    }

    /**
     * Провайдер чата: если выбранный в бекофисе выключили —
     * сбрасываем на дефолт (ai-orchestrator сам подставит дефолт при null).
     */
    private function resolveProvider(Chat $chat): ?string
    {
        $settings = (array) ($chat->settings ?? []);
        $slug = is_string($settings['provider'] ?? null) ? $settings['provider'] : null;

        if ($slug === null) {
            return null;
        }

        $catalog = app(AiProviderCatalog::class);

        if ($catalog->isEnabled($slug)) {
            return $slug;
        }

        if ($catalog->catalog() !== []) {
            unset($settings['provider']);
            $chat->settings = $settings;
            $chat->save();

            Log::info('chat.provider_reset', ['chat_id' => $chat->id, 'provider' => $slug]);
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function payload(Message $message): array
    {
        return [
            'id' => $message->id,
            'chat_id' => $message->chat_id,
            'role' => $message->role,
            'content' => $message->content,
            'status' => $message->status,
            'variant_index' => $message->variant_index,
            'parent_id' => $message->parent_id,
        ];
    }
}
