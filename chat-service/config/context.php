<?php

declare(strict_types=1);

/*
| Стратегия сборки контекста для LLM (TICKET-030).
| Дефолты можно переопределить на уровне чата: chats.settings.context.
| Free/Pro капы применяются поверх (TICKET-031).
*/
return [
    // Сколько последних сообщений уходит в промпт (никогда не весь диалог)
    'recent_limit' => (int) env('CONTEXT_RECENT_LIMIT', 15),
    'recent_limit_free' => (int) env('CONTEXT_RECENT_LIMIT_FREE', 8),

    // Слои памяти: можно отключать на чате
    'summary_enabled' => true,
    'lore_enabled' => true,
    'pins_enabled' => true,

    // Стиль ответов (TICKET-100): balanced | cinematic | playful | minimal
    'style' => env('CONTEXT_STYLE', 'balanced'),

    // Жёсткий бюджет промпта: при превышении режем историю, затем слои
    'max_context_tokens' => (int) env('CONTEXT_MAX_TOKENS', 6000),
    'reserve_tokens' => (int) env('CONTEXT_RESERVE_TOKENS', 400),
];
