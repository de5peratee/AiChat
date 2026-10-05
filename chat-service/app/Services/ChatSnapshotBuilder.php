<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Заморозка системного промта в момент создания чата (TICKET-010).
 * Смена шаблона/модели mid-chat пересобирает snapshot только для будущих ответов —
 * история и старые сообщения не переписываются (паттерн ChatGPT model selector).
 * Полная сборка контекста с историей — ChatContextBuilder (015).
 */
final class ChatSnapshotBuilder
{
    public const VERSION = 1;

    public const DEFAULT_TEMPERATURE = 0.80;

    public const DEFAULT_TOP_P = 1.00;

    public const DEFAULT_MAX_TOKENS = 1024;

    /** @var array<int, string> */
    private const PLACEHOLDERS = ['{{world_lore}}', '{{persona}}', '{{location}}', '{{history_summary}}', '{{recent_history}}'];

    /**
     * @param  array<string, mixed>|null  $template
     * @param  array<string, mixed>  $world
     * @param  array<string, mixed>|null  $persona
     * @param  array<string, mixed>|null  $location
     * @return array<string, mixed>
     */
    public static function build(?array $template, array $world, ?array $persona, ?array $location): array
    {
        $body = $template['system_prompt_body'] ?? self::defaultBody();

        $worldLore = (string) ($world['description'] ?? '');
        if (! empty($world['rules'])) {
            $worldLore .= "\nПравила: ".$world['rules'];
        }

        $rendered = strtr($body, [
            '{{world_lore}}' => $worldLore,
            '{{persona}}' => (string) ($persona['definition'] ?? 'Персона не выбрана.'),
            '{{location}}' => $location !== null
                ? $location['name'].': '.$location['description']
                : 'Локация не выбрана.',
            '{{history_summary}}' => '—',
            '{{recent_history}}' => '—',
        ]);

        return [
            'version' => self::VERSION,
            'rendered_system' => $rendered,
            'source' => [
                'world_id' => $world['id'] ?? null,
                'world_updated_at' => $world['updated_at'] ?? null,
                'persona_id' => $persona['id'] ?? null,
                'template_id' => $template['id'] ?? null,
            ],
            'params' => [
                'temperature' => (float) ($template['temperature'] ?? self::DEFAULT_TEMPERATURE),
                'top_p' => (float) ($template['top_p'] ?? self::DEFAULT_TOP_P),
                'max_tokens' => (int) ($template['max_tokens'] ?? self::DEFAULT_MAX_TOKENS),
                'model' => (string) ($template['model'] ?? config('services.ai_model_default', 'gpt-4o-mini')),
            ],
        ];
    }

    public static function defaultBody(): string
    {
        return implode("\n", [
            'Мир: {{world_lore}}',
            'Персона: {{persona}}',
            'Текущая локация: {{location}}',
        ]);
    }

    public static function hasPlaceholders(string $body): bool
    {
        return str_contains($body, '{{');
    }

    /** @return array<int, string> */
    public static function placeholders(): array
    {
        return self::PLACEHOLDERS;
    }
}
