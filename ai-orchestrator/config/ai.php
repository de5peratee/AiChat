<?php

declare(strict_types=1);

return [
    /*
    | Провайдер LLM: openai | anthropic | ollama | fake (TICKET-014).
    | Смена — только env, без правок кода (фабрика в App\Llm\LlmProviderFactory).
    */
    'provider' => env('AI_PROVIDER', 'fake'),

    'api_key' => env('AI_API_KEY', ''),
    'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'ollama_url' => env('OLLAMA_URL', 'http://localhost:11434/v1'),

    'default_model' => env('AI_MODEL_DEFAULT', 'gpt-4o-mini'),
    'cheap_model' => env('AI_MODEL_CHEAP', env('AI_MODEL_DEFAULT', 'gpt-4o-mini')),
    // Фолбэк-модель: одна попытка после исчерпания ретраев (пусто = без фолбэка)
    'fallback_model' => env('AI_FALLBACK_MODEL', ''),

    'timeout' => (int) env('AI_TIMEOUT', 60),
    // Стрим не должен резаться общим таймаутом: отдельный (idle) лимит и короткий connect.
    'stream_timeout' => (int) env('AI_STREAM_TIMEOUT', 300),
    'connect_timeout' => (int) env('AI_CONNECT_TIMEOUT', 10),

    // Ретраи: 3 попытки с exp backoff 1/2/4с (в тестах 0)
    'retries' => (int) env('AI_RETRIES', 3),
    'backoff_ms' => array_map('intval', explode(',', (string) env('AI_BACKOFF_MS', '1000,2000,4000'))),

    // Circuit-breaker: 5 подряд фейлов → пауза 60с
    'circuit_failures' => (int) env('AI_CIRCUIT_FAILURES', 5),
    'circuit_ttl' => (int) env('AI_CIRCUIT_TTL', 60),

    // Детерминированный текст Fake-провайдера (тесты/локалка без ключей)
    'fake_reply' => env('AI_FAKE_REPLY', 'Туман сгущается у ворот, и огонь таверны остаётся позади.'),

    // Fake-классификатор локаций: auto — искать название локации в реплике игрока (dev-демо),
    // либо фиксированный JSON-ответ (тесты/CI)
    'fake_location_auto' => (bool) env('AI_FAKE_LOCATION_AUTO', false),
    'fake_location_result' => env('AI_FAKE_LOCATION_RESULT') !== null
        ? json_decode((string) env('AI_FAKE_LOCATION_RESULT'), true)
        : null,

    // Кредиты (TICKET-023): стартовый баланс demo-юзеров
    'start_balance' => (int) env('START_CREDITS_BALANCE', 1000),
];
