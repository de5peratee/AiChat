<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // TICKET-002: downstream-микросервисы + межсервисный секрет.
    'internal_secret' => env('INTERNAL_SECRET', ''),
    'auth_url' => env('AUTH_SERVICE_URL', 'http://auth-service:8000'),
    'world_url' => env('WORLD_SERVICE_URL', 'http://world-service:8000'),
    'chat_url' => env('CHAT_SERVICE_URL', 'http://chat-service:8000'),
    'ai_url' => env('AI_SERVICE_URL', 'http://ai-orchestrator:8000'),
    // LLM-генерация (в т.ч. reasoning-модели) идёт дольше — отдельный таймаут проксирования.
    'ai_proxy_timeout' => (int) env('AI_PROXY_TIMEOUT', 90),
    // TICKET-018: подпись каналов Reverb (pusher-формат)
    'reverb_app_key' => env('REVERB_APP_KEY', 'local-key'),
    'reverb_app_secret' => env('REVERB_APP_SECRET', 'local-secret'),

];
