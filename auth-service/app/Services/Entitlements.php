<?php

declare(strict_types=1);

namespace App\Services;

/** Матрица прав пользователя по плану (TICKET-031). */
final class Entitlements
{
    /** @return array<string, mixed> */
    public function for(?string $plan): array
    {
        $matrix = (array) config('plans');
        $key = $plan !== null && isset($matrix[$plan]) ? $plan : 'free';

        return ['plan' => $key, ...(array) $matrix[$key]];
    }
}
