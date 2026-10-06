<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\WorldLoreEntry;
use Illuminate\Support\Str;

/**
 * Лор-записи по ключевым словам (паттерн SillyTavern World Info, TICKET-007).
 * Дешёвая детерминированная вставка без вызова LLM — дополняет классификатор 016.
 *
 * Конфиг (AI_WORKFLOW §8 / RESEARCH §4): scan depth 6 сообщений, budget cap 800 токенов,
 * always_on первыми, приоритет по priority DESC и sort_order DESC, лимит 3 записи.
 */
final class LoreInjector
{
    public const SCAN_DEPTH = 6;

    public const MAX_ENTRIES = 3;

    public const TOKEN_BUDGET = 800;

    /**
     * @param  array<int, string>  $recentMessages  последние сообщения чата (текст)
     * @return array{entries: array<int, array{id: int, title: string, content: string}>, tokens: int}
     */
    public function forWorld(int $worldId, array $recentMessages): array
    {
        $scan = array_slice(array_values(array_filter($recentMessages, is_string(...))), -self::SCAN_DEPTH);
        $haystack = mb_strtolower(implode("\n", $scan));

        $candidates = WorldLoreEntry::query()
            ->where('world_id', $worldId)
            ->where('enabled', true)
            ->orderByDesc('priority')
            ->orderByDesc('sort_order')
            ->get();

        $selected = [];
        $tokens = 0;

        foreach ($candidates->where('always_on', true) as $entry) {
            if ($this->fits($entry, $tokens)) {
                $selected[] = $entry;
                $tokens += $this->tokens($entry->content);
            }
        }

        foreach ($candidates->where('always_on', false) as $entry) {
            if (count($selected) >= self::MAX_ENTRIES) {
                break;
            }
            if (! $this->matches($entry, $haystack)) {
                continue;
            }
            if (! $this->passesProbability($entry)) {
                continue;
            }
            if (! $this->fits($entry, $tokens)) {
                continue;
            }
            $selected[] = $entry;
            $tokens += $this->tokens($entry->content);
        }

        return [
            'entries' => array_map(static fn (WorldLoreEntry $e): array => [
                'id' => $e->id,
                'title' => $e->title,
                'content' => $e->content,
            ], $selected),
            'tokens' => $tokens,
        ];
    }

    /** @param array<int, string> $keywords */
    private function matches(WorldLoreEntry $entry, string $haystack): bool
    {
        if ($haystack === '') {
            return false;
        }
        foreach ((array) $entry->keywords as $keyword) {
            $keyword = mb_strtolower(trim((string) $keyword));
            if ($keyword !== '' && Str::contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function passesProbability(WorldLoreEntry $entry): bool
    {
        $probability = (float) $entry->probability;
        if ($probability >= 1.0) {
            return true;
        }
        if ($probability <= 0.0) {
            return false;
        }

        return random_int(1, 1000) <= (int) round($probability * 1000);
    }

    private function fits(WorldLoreEntry $entry, int $usedTokens): bool
    {
        return $usedTokens + $this->tokens($entry->content) <= self::TOKEN_BUDGET;
    }

    private function tokens(string $content): int
    {
        return (int) ceil(mb_strlen($content) / 4);
    }
}
