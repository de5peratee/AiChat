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

    // TICKET-010: соседи по монорепо + межсервисный секрет
    'internal_secret' => env('INTERNAL_SECRET', ''),
    'world_url' => env('WORLD_SERVICE_URL', 'http://world-service:8000'),
    'auth_url' => env('AUTH_SERVICE_URL', 'http://auth-service:8000'),
    'ai_url' => env('AI_SERVICE_URL', 'http://ai-orchestrator:8000'),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
    'ai_model_default' => env('AI_MODEL_DEFAULT', 'gpt-4o-mini'),
    'ai_model_cheap' => env('AI_MODEL_CHEAP', 'gpt-4o-mini'),
    'stream_driver' => env('STREAM_DRIVER', 'redis'),
    'location_check_every' => (int) env('LOCATION_CHECK_EVERY', 5),
    'location_confidence_min' => (float) env('LOCATION_CONFIDENCE_MIN', 0.75),
    'summary_every' => (int) env('SUMMARY_EVERY', 20),

];
