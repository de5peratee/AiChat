<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\ChatSummarized;
use App\Llm\LlmClient;
use App\Models\Chat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Память: сжимает старые сообщения в «хронику»,
 * двигает summary_upto и предлагает до 3 AI-пинов (юзер подтверждает/удаляет).
 */
final class SummarizeChat implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const MAX_AI_PINS = 3;

    public const MAX_PINS_PER_CHAT = 30;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [30, 60, 120];

    public function __construct(public readonly int $chatId)
    {
        $this->onQueue('summaries');
    }

    public function handle(LlmClient $llm): void
    {
        $chat = Chat::find($this->chatId);
        if ($chat === null) {
            return;
        }

        $since = (int) ($chat->summary_upto_message_id ?? 0);
        $messages = $chat->messages()
            ->active()
            ->activeVariants()
            ->where('id', '>', $since)
            ->orderBy('id')
            ->get();

        if ($messages->count() < max(1, (int) config('services.summary_every'))) {
            return;
        }

        $transcript = $messages->map(
            fn ($m): string => ($m->role === 'user' ? 'Игрок: ' : 'Мир: ').$m->content
        )->all();

        $summary = trim($llm->summarize($transcript, ['chat_id' => $chat->id]));
        if ($summary === '') {
            return;
        }

        $chat->update([
            'summary' => $summary,
            'summary_upto_message_id' => (int) $messages->last()->id,
        ]);

        $this->suggestAiPins($chat, $summary);

        broadcast(new ChatSummarized($chat->id, $summary));
    }

    /** До 3 кандидатов-пинов из предложений хроники, без дублей и при лимите 30. */
    private function suggestAiPins(Chat $chat, string $summary): void
    {
        $existing = $chat->pins()->pluck('content')->all();
        $sentences = preg_split('/(?<=[.!?])\s+/u', $summary) ?: [];
        $added = 0;

        foreach ($sentences as $sentence) {
            if ($added >= self::MAX_AI_PINS) {
                return;
            }
            $sentence = trim($sentence);
            if ($sentence === '' || mb_strlen($sentence) > 500 || in_array($sentence, $existing, true)) {
                continue;
            }
            if ($chat->pins()->count() >= self::MAX_PINS_PER_CHAT) {
                return;
            }
            $chat->pins()->create(['content' => $sentence, 'created_by' => 0, 'is_ai' => true]);
            $added++;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SummarizeChat failed', ['chat_id' => $this->chatId, 'error' => $e->getMessage()]);
    }
}
