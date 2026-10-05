<?php

declare(strict_types=1);

/* Лимиты миров по плану (TICKET-031). null = без ограничений. */
return [
    'free_limit' => (int) env('FREE_WORLDS', 3),
];
