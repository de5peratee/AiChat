<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\GenerateAiReply;
use App\Models\Chat;
use App\Models\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Отправка/правка/оценка сообщений.
 * Идемпотентность — UNIQUE(client_message_id) + firstOrCreate.
 */
final class MessageService
{
    public function __construct(
        private readonly ModerationService $moderation,
        private readonly CreditsClient $credits,
    ) {}

    public const MAX_CONTENT = 8000;

    public const STOP_TTL_SECONDS = 60;

    /** @param array{content: string, client_message_id: string} $data
     *  @return array{message: Message, created: bool} */
    public function send(Chat $chat, array $data): array
    {
        $existing = Message::where('client_message_id', $data['client_message_id'])->first();
        if ($existing !== null) {
            if ((int) $existing->chat_id !== (int) $chat->id) {
                throw ValidationException::withMessages(['client_message_id' => ['UUID уже использован в другом чате.']]);
            }

            return ['message' => $existing, 'created' => false];
        }

        // Pre-check модерации: block — 422 без записи сообщения и без job'а
        $verdict = $this->moderation->check($data['content']);
        if ($verdict['action'] === 'block') {
            $this->moderation->record((int) $chat->id, null, $verdict);

            throw ValidationException::withMessages(['content' => ['Сообщение отклонено модерацией.']]);
        }

        $parentId = Message::forChat($chat->id)->active()->max('id');

        $message = $chat->messages()->create([
            'role' => 'user',
            'content' => $data['content'],
            'client_message_id' => $data['client_message_id'],
            'status' => 'done',
            'parent_id' => $parentId,
        ]);

        if ($verdict['action'] === 'warn') {
            $this->moderation->record((int) $chat->id, $message->id, $verdict);
        }

        $chat->update(['last_message_at' => now()]);
        $this->credits->spendMessage((int) $chat->user_id, $message);

        GenerateAiReply::dispatch($chat->id, $message->id);

        return ['message' => $message, 'created' => true];
    }

    /** Edit & resubmit: ветка после старого сообщения инвалидируется. */
    public function edit(Chat $chat, Message $message, array $data): Message
    {
        if ($message->role !== 'user') {
            throw ValidationException::withMessages(['message' => ['Редактировать можно только свои сообщения.']]);
        }

        // Модерация правит так же, как отправку: нельзя обойти pre-check редактированием.
        $verdict = $this->moderation->check($data['content']);
        if ($verdict['action'] === 'block') {
            $this->moderation->record((int) $chat->id, (int) $message->id, $verdict);

            throw ValidationException::withMessages(['content' => ['Сообщение отклонено модерацией.']]);
        }

        // Старое и всё, что после него — superseded (ветка пересоздаётся)
        Message::forChat($chat->id)
            ->where('id', '>=', $message->id)
            ->where('status', '!=', 'superseded')
            ->update(['status' => 'superseded']);

        $new = $chat->messages()->create([
            'role' => 'user',
            'content' => $data['content'],
            'client_message_id' => $data['client_message_id'],
            'status' => 'done',
            'parent_id' => $message->parent_id,
        ]);

        if ($verdict['action'] === 'warn') {
            $this->moderation->record((int) $chat->id, $new->id, $verdict);
        }

        $chat->update(['last_message_at' => now()]);
        GenerateAiReply::dispatch($chat->id, $new->id);

        return $new;
    }

    /**
     * Выбор ветки (варианта) ответа: выбранный вариант становится активным,
     * остальные варианты группы и все сообщения после группы уходят в superseded,
     * чтобы диалог продолжился именно с выбранной ветки.
     */
    public function activateVariant(Message $message): void
    {
        $parentId = $message->parent_id;
        if ($message->role !== 'assistant' || $parentId === null) {
            throw ValidationException::withMessages(['message' => ['Выбрать можно только вариант ответа ассистента.']]);
        }

        DB::transaction(function () use ($message, $parentId): void {
            $chatId = (int) $message->chat_id;

            // Выбранный вариант — активен (снимаем superseded, если был архивирован).
            $message->update([
                'status' => $message->status === 'superseded' ? 'done' : $message->status,
                'superseded_by' => null,
            ]);

            // Остальные варианты этой группы — в архив.
            Message::forChat($chatId)
                ->where('parent_id', $parentId)
                ->where('id', '!=', $message->id)
                ->where('status', '!=', 'superseded')
                ->update(['status' => 'superseded', 'superseded_by' => $message->id]);

            // Всё, что шло после группы, больше не принадлежит выбранной ветке.
            $lastVariantId = (int) Message::withTrashed()->where('parent_id', $parentId)->max('id');
            Message::forChat($chatId)
                ->where('id', '>', $lastVariantId)
                ->where('status', '!=', 'superseded')
                ->update(['status' => 'superseded', 'superseded_by' => $message->id]);
        });
    }

    public function rate(Message $message, int $value): Message
    {
        $message->update(['rating' => $value]);

        return $message;
    }

    public function unrate(Message $message): Message
    {
        $message->update(['rating' => null]);

        return $message;
    }

    /** Stop-флаг для GenerateAiReply (015) и SSE-хендлера (012). */
    public function stop(int $chatId): void
    {
        Cache::put("stop:{$chatId}", 1, self::STOP_TTL_SECONDS);
    }

    /** Удаление одного сообщения (паттерн ST). User-msg инвалидирует следующие ответы. */
    public function delete(Chat $chat, Message $message): void
    {
        if ($message->role === 'user') {
            Message::forChat($chat->id)
                ->where('id', '>', $message->id)
                ->where('status', '!=', 'superseded')
                ->update(['status' => 'superseded', 'superseded_by' => $message->id]);
        }
        $message->delete();
    }
}
