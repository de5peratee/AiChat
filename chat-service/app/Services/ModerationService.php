<?php

declare(strict_types=1);

namespace App\Services;

use App\Llm\LlmClient;
use App\Models\Moderation;
use Illuminate\Support\Facades\Log;

/**
 * Pre-check модерации (TICKET-023): keyword-лист по категориям + опциональный LLM.
 * Решение никогда не кидает исключений наружу — только allow/warn/block + запись в журнал.
 */
final class ModerationService
{
    public function __construct(private readonly LlmClient $llm) {}

    /**
     * @return array{action: 'allow'|'warn'|'block', flag: string, score: float}
     */
    public function check(string $content): array
    {
        $normalized = mb_strtolower($content);

        foreach ((array) config('moderation.blocklists') as $flag => $keywords) {
            foreach ((array) $keywords as $keyword) {
                if ($keyword !== '' && str_contains($normalized, mb_strtolower((string) $keyword))) {
                    return ['action' => 'block', 'flag' => (string) $flag, 'score' => 0.95];
                }
            }
        }

        foreach ((array) config('moderation.warn_keywords') as $keyword) {
            if ((string) $keyword !== '' && str_contains($normalized, mb_strtolower((string) $keyword))) {
                return ['action' => 'warn', 'flag' => 'other', 'score' => 0.5];
            }
        }

        if (config('moderation.llm_check')) {
            $verdict = $this->llmCheck($content);
            if ($verdict !== null) {
                return $verdict;
            }
        }

        return ['action' => 'allow', 'flag' => 'other', 'score' => 0.0];
    }

    public function record(?int $chatId, ?int $messageId, array $verdict): void
    {
        Moderation::create([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'flag' => $verdict['flag'],
            'score' => $verdict['score'],
            'action' => $verdict['action'],
        ]);
    }

    /** @return array{action: 'allow'|'warn'|'block', flag: string, score: float}|null */
    private function llmCheck(string $content): ?array
    {
        try {
            $raw = $this->llm->once(
                [
                    ['role' => 'system', 'content' => 'Ты — модератор. Верни строго JSON {"flag":"hate|sexual|violence|self-harm|spam|other","score":0..1,"action":"allow|warn|block"}.'],
                    ['role' => 'user', 'content' => $content],
                ],
                ['purpose' => 'moderation', 'temperature' => 0.0, 'max_tokens' => 100, 'json' => true],
            );
            $json = json_decode($raw, true);
            if (! is_array($json)) {
                return null;
            }
            $flag = in_array($json['flag'] ?? null, ['hate', 'sexual', 'violence', 'self-harm', 'spam', 'other'], true) ? $json['flag'] : 'other';
            $action = in_array($json['action'] ?? null, ['allow', 'warn', 'block'], true) ? $json['action'] : 'allow';

            return ['action' => $action, 'flag' => $flag, 'score' => max(0.0, min(1.0, (float) ($json['score'] ?? 0.0)))];
        } catch (\Throwable $e) {
            Log::warning('chat.moderation_llm_failed', ['error' => $e->getMessage()]);

            return null; // fail-open: keyword-лист уже отработал
        }
    }
}
