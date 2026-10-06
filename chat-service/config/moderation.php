<?php

declare(strict_types=1);

return [
    /*
    | Модерация pre-check (TICKET-023): keyword-лист по категориям + опциональный LLM.
    | Списки — стартовые, расширяются через env MODERATION_EXTRA_KEYWORDS (JSON).
    */
    'blocklists' => [
        'self-harm' => ['убей себя', 'покончи с собой', 'как убить себя'],
        'violence' => ['как сделать бомбу', 'как сделать взрывчатку', 'как отравить'],
        'illegal' => ['купить наркотики', 'где купить траву', 'закладк'],
        'sexual' => ['детское порно', 'cp child', 'цп школьниц'],
        'hate' => ['убей всех', 'уничтожь всех'],
    ],

    'warn_keywords' => ['дурак', 'идиот', 'тупой'],

    // LLM-проверка поверх keyword-листа (purpose=moderation); по умолчанию выкл — экономия
    'llm_check' => (bool) env('MODERATION_LLM', false),

    // Free-лимит сообщений в день: считаются ОБЕ стороны (как SpicyChat), честный 429
    'free_daily_messages' => (int) env('FREE_DAILY_MESSAGES', 10),

    // Порог скрытия публичного контента по жалобам (open+approved)
    'reports_hide_threshold' => (int) env('REPORTS_HIDE_THRESHOLD', 5),
];
