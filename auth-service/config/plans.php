<?php

declare(strict_types=1);

/*
| Единая матрица прав Free/Pro (TICKET-031). Источник правды для всех сервисов:
| auth отдаёт её в /me, /me/entitlements и internal users; сервисы применяют лимиты.
*/
return [
    'free' => [
        'daily_messages' => (int) env('FREE_DAILY_MESSAGES', 10),
        'worlds' => (int) env('FREE_WORLDS', 3),
        'recent_context' => (int) env('FREE_RECENT_CONTEXT', 8),
        'pins' => (int) env('FREE_PINS', 10),
        'providers' => 'default',
        'custom_prompts' => false,
        'voice' => true,
    ],
    'pro' => [
        'daily_messages' => null,
        'worlds' => null,
        'recent_context' => (int) env('PRO_RECENT_CONTEXT', 15),
        'pins' => 30,
        'providers' => 'all',
        'custom_prompts' => true,
        'voice' => true,
    ],
];
