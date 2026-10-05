<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Location;
use App\Models\Persona;
use App\Models\PromptTemplate;
use App\Models\World;

/**
 * Preview-рендер системного промта (TICKET-008).
 * Полная сборка контекста с историей — в job GenerateAiReply (015);
 * здесь только постоянные части, чтобы показать пользователю результат и бюджет токенов.
 */
final class PromptPreviewService
{
    public const BUDGET_OK = 1000;

    public const BUDGET_WARN = 1500;

    /** @return array{rendered_system_prompt: string, estimated_tokens: int, budget: string} */
    public function render(PromptTemplate $template, World $world, ?Persona $persona, ?Location $location): array
    {
        $replacements = [
            '{{world_lore}}' => $this->worldLore($world),
            '{{persona}}' => $persona?->definition ?? 'Персона не выбрана.',
            '{{location}}' => $location !== null
                ? $location->name.': '.$location->description
                : 'Локация не выбрана.',
            '{{history_summary}}' => '—',
            '{{recent_history}}' => '—',
        ];

        $rendered = strtr($template->system_prompt_body, $replacements);
        $tokens = (int) ceil(mb_strlen($rendered) / 4);

        return [
            'rendered_system_prompt' => $rendered,
            'estimated_tokens' => $tokens,
            'budget' => $this->budget($tokens),
        ];
    }

    private function worldLore(World $world): string
    {
        $parts = [$world->description];
        if ($world->rules !== null && $world->rules !== '') {
            $parts[] = 'Правила: '.$world->rules;
        }

        return implode("\n", $parts);
    }

    /** Зоны токен-метра из RESEARCH.md §2: hard max 2000 персонажных токенов. */
    private function budget(int $tokens): string
    {
        if ($tokens > self::BUDGET_WARN) {
            return 'over';
        }

        return $tokens >= self::BUDGET_OK ? 'warn' : 'ok';
    }
}
