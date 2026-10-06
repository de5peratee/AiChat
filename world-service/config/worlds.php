<?php

declare(strict_types=1);

/* Лимиты миров по плану (TICKET-031). null = без ограничений. */
return [
    'free_limit' => (int) env('FREE_WORLDS', 3),

    /* Резолв имён создателей через auth-service (TICKET-065). В тестах выключено. */
    'owners_enabled' => (bool) env('WORLD_OWNERS_ENABLED', true),
];
