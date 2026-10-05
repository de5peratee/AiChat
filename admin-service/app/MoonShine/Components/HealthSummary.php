<?php

declare(strict_types=1);

namespace App\MoonShine\Components;

use App\Services\SystemHealth;
use MoonShine\UI\Components\MoonShineComponent;

/**
 * Компактная сводка состояния системы (для дашборда).
 */
final class HealthSummary extends MoonShineComponent
{
    protected string $view = 'admin.health-summary';

    /**
     * @return array<string, mixed>
     */
    protected function viewData(): array
    {
        $health = app(SystemHealth::class);
        $checks = collect($health->checks())
            ->filter(fn (array $check): bool => str_starts_with($check['key'], 'service_')
                || in_array($check['key'], ['queue', 'failed_jobs'], true))
            ->values()
            ->all();

        $all = $health->checks();

        return [
            'problems' => collect($checks)->whereNotIn('status', [SystemHealth::OK])->values()->all(),
            'summary' => $health->summary($all),
            'overall' => $health->overall($all),
        ];
    }
}
